<?php

namespace Plugin\AdminInsights\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ReportService
{
    private const ONLINE = 'plugin_insight_online';
    private const ONLINE_USERS = 'plugin_insight_online_users';
    private const ORDERS = 'plugin_insight_orders';
    private const PAYMENTS = 'plugin_insight_payments';
    private const STATE_KEYS = ['orders_synced_at', 'online_sampled_at', 'traffic_received_at'];
    private const TRAFFIC_SUMS = 'SUM(u) AS node_u, SUM(d) AS node_d, SUM(billed_u) AS user_u, SUM(billed_d) AS user_d';
    private const PAYMENT_SUMS = 'SUM(total_amount) AS paid_amount, SUM(order_count) AS paid_orders';
    private const TRAFFIC_FIELDS = ['node_u', 'node_d', 'user_u', 'user_d'];
    private const PAYMENT_FIELDS = ['paid_amount', 'paid_orders', 'paid_users'];

    public function __construct(
        private readonly TimeRange $range,
        private readonly ?int $userId = null,
        private readonly ?int $nodeId = null,
    ) {
    }

    public static function metadata(string $timezone, int $maxRangeDays, int $maxExportRows): array
    {
        $meta = [
            'timezone' => $timezone,
            'intervals' => TimeRange::INTERVALS,
            'max_range_days' => $maxRangeDays,
            'max_buckets' => TimeRange::MAX_BUCKETS,
            'max_export_rows' => $maxExportRows,
            'definitions' => [
                'time_range' => '时间区间左闭右开，按配置时区的本地日历分桶，周一为周起点；无偏移的重复本地时间取较早的一次。',
                'traffic' => '应用节点和用户筛选；节点流量为原始字节，用户流量为计费字节。节点按 ID 和协议排名。归档水位前按 UTC 整小时汇总；历史查询与趋势分桶不能切割归档小时，非整小时偏移及 DST 边界也不例外。',
                'online' => '在线指标不应用节点或用户筛选。平均值按实际快照计算，历史人数按快照成员去重；无快照时为 null。当前值取全站最新快照，超过 120 秒为 null。',
                'payments' => '支付按支付秒归属，仅应用用户筛选，不应用节点筛选；金额为 total_amount 整数分，付费用户在各统计区间内去重。',
                'conversion' => '仅应用用户筛选，不应用节点筛选。分母是在区间内建单的去重用户；分子是同批订单中 paid_at 早于区间结束且状态为 1、3、4 的去重用户。0 元已付订单也计入；无建单用户时转化率为 null。',
                'share' => '节点占比按原始流量，套餐占比按支付金额；分母为全体符合筛选的结果，与分页无关。',
            ],
        ];
        return TrafficArchive::read(fn (object $watermarks) => self::withTrafficMetadata($meta, $watermarks));
    }

    private static function withTrafficMetadata(array $meta, object $watermarks): array
    {
        $lastSync = array_fill_keys(self::STATE_KEYS, null);
        foreach (DB::table('plugin_insight_state')->whereIn('key', self::STATE_KEYS)->pluck('value', 'key') as $key => $value) {
            $decoded = json_decode($value, true);
            $lastSync[$key] = $decoded === 0 ? null : $decoded;
        }
        $archivedBefore = (int) $watermarks->archived_before;
        $firstTraffic = DB::table(TrafficArchive::HOURLY)->where('bucket_at', '<', $archivedBefore)->min('bucket_at')
            ?? DB::table(TrafficArchive::DETAIL)->where('bucket_at', '>=', $archivedBefore)->min('bucket_at');
        $meta['last_sync'] = $lastSync;
        $meta['first_observed'] = [
            'online' => DB::table(self::ONLINE)->min('bucket_at'),
            'traffic' => $firstTraffic,
        ];
        $meta['traffic_archive'] = [
            'archived_before' => $archivedBefore ?: null,
            'replay_before' => (int) $watermarks->replay_before ?: null,
            'bucket_seconds' => TrafficArchive::HOUR,
            'timezone' => 'UTC',
        ];
        return $meta;
    }

    public function report(array $meta, int $page, int $perPage, ?int $now = null): array
    {
        return TrafficArchive::read(function (object $watermarks) use ($meta, $page, $perPage, $now): array {
            $archivedBefore = (int) $watermarks->archived_before;
            $this->validateTrafficBounds($archivedBefore, true);
            return $this->buildReport(self::withTrafficMetadata($meta, $watermarks), $page, $perPage, $now, $archivedBefore);
        });
    }

    private function buildReport(array $meta, int $page, int $perPage, ?int $now, int $archivedBefore): array
    {
        $meta['start'] = $this->range->iso($this->range->start);
        $meta['end'] = $this->range->iso($this->range->end);
        $meta['interval'] = $this->range->interval;
        $traffic = $this->numbers($this->traffic($archivedBefore)->selectRaw(self::TRAFFIC_SUMS)->first(), self::TRAFFIC_FIELDS);
        $payment = $this->numbers($this->payments()->selectRaw(self::PAYMENT_SUMS . ', COUNT(DISTINCT user_id) AS paid_users')->first(), self::PAYMENT_FIELDS);
        $cohort = $this->bounds($this->userFilter(DB::table(self::ORDERS)), 'created_at')
            ->selectRaw('COUNT(DISTINCT user_id) AS ordering_users, COUNT(DISTINCT CASE WHEN paid_at < ? AND status IN (1, 3, 4) THEN user_id END) AS converted_users', [$this->range->end])
            ->first();
        $ordering = (int) $cohort->ordering_users;
        $converted = (int) $cohort->converted_users;
        $latest = DB::table(self::ONLINE)->orderByDesc('bucket_at')->first(['bucket_at', 'user_count']);
        $now ??= time();
        $age = $latest === null ? null : $now - (int) $latest->bucket_at;
        $peak = $this->bounds(DB::table(self::ONLINE))->max('user_count');
        $online = [
            'online_current' => $age !== null && $age >= 0 && $age <= 120 ? (int) $latest->user_count : null,
            'online_peak' => $peak === null ? null : (int) $peak,
            'online_unique' => $peak === null ? null : OnlineSnapshots::unique($this->range->start, $this->range->end),
        ];

        $rankPage = function (string $dataset, int $denominator = 0) use ($page, $perPage, $archivedBefore): array {
            $rank = $this->ranking($dataset, $archivedBefore);
            $total = DB::query()->fromSub(clone $rank, 'ranked')->count();
            $data = $page > intdiv(max(0, $total - 1), $perPage) + 1 || $total === 0
                ? [] : $this->ranked($rank, $dataset)->forPage($page, $perPage)->get()
                    ->map(fn ($row) => $this->rankRow($row, $dataset, $denominator))->all();
            return ['data' => $data, 'total' => $total, 'page' => $page, 'per_page' => $perPage];
        };

        return [
            'meta' => $meta,
            'summary' => $online + $traffic + $payment + [
                'ordering_users' => $ordering,
                'converted_users' => $converted,
                'conversion_rate' => $ordering === 0 ? null : $this->percent($converted, $ordering),
            ],
            'series' => $this->series($archivedBefore),
            'nodes' => $rankPage('nodes', $traffic['node_u'] + $traffic['node_d']),
            'users' => $rankPage('users'),
            'plans' => $this->ranked($this->ranking('plans'), 'plans')->get()
                ->map(fn ($row) => $this->rankRow($row, 'plans', $payment['paid_amount']))->all(),
        ];
    }

    public function exportRows(string $dataset, int $limit): iterable
    {
        if ($dataset === 'plans') {
            yield from $this->exportRanking($dataset, $limit);
            return;
        }
        if ($dataset === 'series') {
            yield from TrafficArchive::read(function (object $watermarks): array {
                $archivedBefore = (int) $watermarks->archived_before;
                $this->validateTrafficBounds($archivedBefore, true);
                return $this->series($archivedBefore);
            });
            return;
        }

        // Hold the same view through cursor exhaustion or early disposal.
        $connection = DB::connection();
        $level = $connection->transactionLevel();
        $connection->beginTransaction();
        try {
            $archivedBefore = (int) TrafficArchive::lockForRead()->archived_before;
            $this->validateTrafficBounds($archivedBefore, false);
            yield from $this->exportRanking($dataset, $limit, $archivedBefore);
            $connection->commit();
        } finally {
            if ($connection->transactionLevel() > $level) {
                $connection->rollBack($level);
            }
        }
    }

    private function exportRanking(string $dataset, int $limit, int $archivedBefore = 0): iterable
    {
        $rank = $this->ranking($dataset, $archivedBefore);
        $denominator = match ($dataset) {
            'nodes' => DB::query()->fromSub(clone $rank, 'ranked')->sum('total'),
            'plans' => $this->payments()->sum('total_amount'),
            default => 0,
        };
        // The extra row lets the writer detect overflow before sending HTTP headers.
        foreach ($this->ranked($rank, $dataset)->limit(min($limit, PHP_INT_MAX - 1) + 1)->cursor() as $row) {
            yield $this->rankRow($row, $dataset, (int) $denominator);
        }
    }

    private function series(int $archivedBefore): array
    {
        $traffic = $this->byBucket($this->traffic($archivedBefore), self::TRAFFIC_SUMS);
        $payments = $this->byBucket($this->payments(), self::PAYMENT_SUMS . ', COUNT(DISTINCT user_id) AS paid_users');
        $online = $this->byBucket($this->bounds(DB::table(self::ONLINE)), 'AVG(user_count) AS online_avg, MAX(user_count) AS online_peak');
        $result = [];
        foreach ($this->range->buckets as $index => $bucket) {
            $sample = $online->get($index);
            $result[] = [
                'start' => $this->range->iso($bucket['start']),
                'end' => $this->range->iso($bucket['end']),
                'label' => $bucket['label'],
                'online_avg' => $sample === null ? null : round((float) $sample->online_avg, 2),
                'online_peak' => $sample === null ? null : (int) $sample->online_peak,
            ] + $this->numbers($traffic->get($index), self::TRAFFIC_FIELDS)
                + $this->numbers($payments->get($index), self::PAYMENT_FIELDS);
        }
        return $result;
    }

    private function byBucket(Builder $query, string $select): \Illuminate\Support\Collection
    {
        $expression = $this->bucketCase(0, count($this->range->buckets) - 1);
        return $query->selectRaw("{$expression} AS bucket_index, {$select}")->groupBy('bucket_index')->get()->keyBy('bucket_index');
    }

    // Boundaries are computed in PHP; only trusted integer constants enter SQL. The tree avoids scanning all boundaries per input row.
    private function bucketCase(int $left, int $right): string
    {
        if ($left === $right) {
            return (string) $left;
        }
        $mid = intdiv($left + $right + 1, 2);
        $boundary = $this->range->buckets[$mid]['start'];
        return "CASE WHEN bucket_at < {$boundary} THEN " . $this->bucketCase($left, $mid - 1)
            . ' ELSE ' . $this->bucketCase($mid, $right) . ' END';
    }

    private function ranking(string $dataset, int $archivedBefore = 0): Builder
    {
        return match ($dataset) {
            'nodes' => $this->traffic($archivedBefore)->selectRaw('node_id, protocol, SUM(u) AS u, SUM(d) AS d, SUM(u) + SUM(d) AS total')->groupBy('node_id', 'protocol'),
            'users' => $this->traffic($archivedBefore)->selectRaw('user_id, SUM(billed_u) AS u, SUM(billed_d) AS d, SUM(billed_u) + SUM(billed_d) AS total')->groupBy('user_id'),
            'plans' => $this->payments()->selectRaw('plan_id, ' . self::PAYMENT_SUMS)->groupBy('plan_id'),
        };
    }

    private function ranked(Builder $rank, string $dataset): Builder
    {
        $query = DB::query()->fromSub($rank, 'ranked')->select('ranked.*');
        return match ($dataset) {
            'nodes' => $query->leftJoin('v2_server', 'v2_server.id', '=', 'ranked.node_id')->addSelect('v2_server.name')
                ->orderByDesc('ranked.total')->orderBy('ranked.node_id')->orderBy('ranked.protocol'),
            'users' => $query->leftJoin('v2_user', 'v2_user.id', '=', 'ranked.user_id')->addSelect('v2_user.email')
                ->orderByDesc('ranked.total')->orderBy('ranked.user_id'),
            'plans' => $query->leftJoin('v2_plan', 'v2_plan.id', '=', 'ranked.plan_id')->addSelect('v2_plan.name')
                ->orderByDesc('ranked.paid_amount')->orderBy('ranked.plan_id'),
        };
    }

    private function rankRow(object $row, string $dataset, int $denominator): array
    {
        return match ($dataset) {
            'nodes' => ['node_id' => (int) $row->node_id, 'name' => $row->name, 'protocol' => $row->protocol]
                + $this->numbers($row, ['u', 'd', 'total']) + ['share' => $this->percent((int) $row->total, $denominator)],
            'users' => ['user_id' => (int) $row->user_id, 'email' => $row->email] + $this->numbers($row, ['u', 'd', 'total']),
            'plans' => ['plan_id' => (int) $row->plan_id, 'name' => $row->name] + $this->numbers($row, ['paid_amount', 'paid_orders'])
                + ['share' => $this->percent((int) $row->paid_amount, $denominator)],
        };
    }

    private function numbers(?object $row, array $columns): array
    {
        $values = [];
        foreach ($columns as $column) {
            $values[$column] = (int) ($row?->{$column} ?? 0);
        }
        return $values;
    }

    private function percent(int $part, int $total): float
    {
        return $total === 0 ? 0.0 : round($part / $total * 100, 2);
    }

    private function bounds(Builder $query, string $column = 'bucket_at'): Builder
    {
        return $query->where($column, '>=', $this->range->start)->where($column, '<', $this->range->end);
    }

    private function userFilter(Builder $query): Builder
    {
        return $this->userId === null ? $query : $query->where('user_id', $this->userId);
    }

    private function validateTrafficBounds(int $archivedBefore, bool $series): void
    {
        if ($archivedBefore === 0 || $this->range->start >= $archivedBefore) {
            return;
        }
        foreach (['start' => $this->range->start, 'end' => $this->range->end] as $field => $boundary) {
            if ($boundary < $archivedBefore && $boundary % TrafficArchive::HOUR !== 0) {
                throw ValidationException::withMessages([$field => '归档流量查询的历史边界必须对齐 UTC 整小时。']);
            }
        }
        if ($series) {
            foreach ($this->range->buckets as $bucket) {
                if ($bucket['end'] >= $archivedBefore) {
                    break;
                }
                if ($bucket['end'] % TrafficArchive::HOUR !== 0) {
                    throw ValidationException::withMessages(['interval' => '趋势分桶切割了已归档的 UTC 小时，请调整区间、粒度或报表时区。']);
                }
            }
        }
    }

    private function traffic(int $archivedBefore): Builder
    {
        $detail = $this->trafficTier(TrafficArchive::DETAIL);
        if ($archivedBefore === 0 || $this->range->start >= $archivedBefore) {
            return $detail;
        }
        $hourly = $this->trafficTier(TrafficArchive::HOURLY)->where('bucket_at', '<', $archivedBefore);
        if ($this->range->end <= $archivedBefore) {
            return $hourly;
        }
        $detail->where('bucket_at', '>=', $archivedBefore);
        return DB::query()->fromSub($hourly->select(TrafficArchive::COLUMNS)
            ->unionAll($detail->select(TrafficArchive::COLUMNS)), 'traffic');
    }

    private function trafficTier(string $table): Builder
    {
        $query = $this->userFilter($this->bounds(DB::table($table)));
        return $this->nodeId === null ? $query : $query->where('node_id', $this->nodeId);
    }

    private function payments(): Builder
    {
        return $this->userFilter($this->bounds(DB::table(self::PAYMENTS)));
    }
}
