<?php

namespace Plugin\AdminInsights\Services;

use App\Models\Order;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

final class RegistrationCommissionService
{
    private const REGISTRATION_AGGREGATES = 'COUNT(*) AS registrations, COUNT(invite_user_id) AS invited_registrations, COUNT(*) - COUNT(invite_user_id) AS direct_registrations';
    private const REGISTRATION_FIELDS = ['registrations', 'invited_registrations', 'direct_registrations'];
    private const COMMISSION_AMOUNTS = 'COALESCE(SUM(settled_amount), 0) AS settled_amount, COALESCE(SUM(pending_confirmation_order_accrual), 0) AS pending_confirmation_order_accrual';
    private const COMMISSION_AGGREGATES = "COUNT(CASE WHEN status = 'settled' THEN 1 END) AS settled_logs, COUNT(CASE WHEN status IN ('pending_confirmation', 'processing') THEN 1 END) AS pending_confirmation_orders, " . self::COMMISSION_AMOUNTS;
    private const COMMISSION_FIELDS = ['settled_logs', 'settled_amount', 'pending_confirmation_orders', 'pending_confirmation_order_accrual'];

    public function __construct(
        private readonly TimeRange $range,
        private readonly ?int $userId = null,
        private readonly ?int $inviteUserId = null,
        private readonly ?int $commissionType = null,
        private readonly ?int $paymentId = null,
    ) {
    }

    public static function metadata(array $meta): array
    {
        $meta['commission_types'] = Order::$typeMap;
        $meta['definitions'] += [
            'registrations' => '按 v2_user.created_at 统计现存用户账号；当前 invite_user_id 非 NULL 归为受邀，否则归为直接注册。邀请关系和邮箱均为查询时当前值，不是注册时历史快照，已删除账号不计入。user_id 筛注册用户，invite_user_id 筛当前邀请人。',
            'commission_settled' => 'settled_logs 和 settled_amount 按 v2_commission_log.created_at 统计区间内实际发放记录的笔数和 get_amount 总额（整数分）。每行是一笔发放记录，同一订单可能有多条；invite_user_id 为实际收款人，user_id 为被邀请的下单用户。',
            'commission_pending' => 'pending_confirmation_orders 和 pending_confirmation_order_accrual 按 v2_order.created_at 统计待确认（已完成且 commission_status=0）和发放中（已完成或开通中且 commission_status=1）的订单数和预估金额；订单须有直接邀请人且 commission_balance 大于 0（整数分）。金额不是历史快照、实际待发或可提现金额；invite_user_id 为订单直接邀请人，user_id 为下单用户，不按多层分配拆分。',
            'commission_cumulative' => 'cumulative_settled_amount 为全站当前保留的所有发放日志 get_amount 总额（整数分），不应用时间或其他筛选；不推算缺失日志。',
            'commission_balance' => 'current_commission_balance 为全站现存用户当前 v2_user.commission_balance 合计（整数分），不应用时间或其他筛选，不包含普通余额 balance，不是历史余额。',
            'commission_type' => 'commission_type 筛选订单 type。已发日志按 trade_no 左关联订单；无关联订单时仍保留日志，order_type 与 order_type_name 为 null，指定类型时不匹配。注册与佣金均不应用 node_id 筛选。',
            'commission_payment' => 'payment_id 筛选订单支付渠道，仅影响区间佣金。渠道按订单 payment_id 分组，无关联订单或订单未记录渠道时为 null；指定渠道时不匹配这些记录。',
            'commission_breakdowns' => 'channels 和 recipients 使用与区间佣金相同的筛选，分别汇总 settled_amount 与 pending_confirmation_order_accrual（整数分）。recipients 按已发日志的实际收款人或预估订单的直接邀请人分组，按已发金额、预估金额依次降序，金额相同时按 ID 升序，最多 10 位。',
        ];
        return $meta;
    }

    public function report(int $page, int $perPage, string $scope = 'all'): array
    {
        // Laravel routes reads within this transaction to the write PDO.
        return DB::connection()->transaction(function () use ($page, $perPage, $scope): array {
            $report = [];
            if ($scope === 'all' || $scope === 'registrations') {
                $report['registrations'] = $this->dataset('registrations', self::REGISTRATION_AGGREGATES, self::REGISTRATION_FIELDS, $page, $perPage);
            }
            if ($scope === 'all' || $scope === 'commissions') {
                $report['commissions'] = $this->dataset('commissions', self::COMMISSION_AGGREGATES, self::COMMISSION_FIELDS, $page, $perPage);
            }
            return $report;
        });
    }

    public function exportRows(string $dataset, int $limit): iterable
    {
        $limit = min($limit, PHP_INT_MAX - 1) + 1;
        if ($dataset === 'registrations_summary') {
            $index = 0;
            foreach ($this->bucketRows('registrations', self::REGISTRATION_AGGREGATES, self::REGISTRATION_FIELDS) as $row) {
                yield $row;
                if (++$index === $limit) {
                    break;
                }
            }
            return;
        }
        foreach ($this->orderedRows($dataset)->limit($limit)->cursor() as $row) {
            yield $this->formatRow($dataset, $row);
        }
    }

    private function dataset(string $dataset, string $aggregates, array $fields, int $page, int $perPage): array
    {
        $series = [];
        $summary = array_fill_keys($fields, 0);
        foreach ($this->bucketRows($dataset, $aggregates, $fields) as $row) {
            $series[] = $row;
            foreach ($fields as $field) {
                $summary[$field] += $row[$field];
            }
        }
        $isCommission = $dataset === 'commissions';
        $total = $isCommission ? $summary['settled_logs'] + $summary['pending_confirmation_orders'] : $summary['registrations'];
        if ($isCommission) {
            $summary['cumulative_settled_amount'] = (int) DB::table('v2_commission_log')->sum('get_amount');
            $summary['current_commission_balance'] = (int) DB::table('v2_user')->sum('commission_balance');
        }
        $data = $total === 0 || $page > intdiv($total - 1, $perPage) + 1 ? []
            : $this->orderedRows($dataset)->forPage($page, $perPage)->get()->map(fn ($row) => $this->formatRow($dataset, $row))->all();
        $result = [
            'summary' => $summary,
            'series' => $series,
            'rows' => ['data' => $data, 'total' => $total, 'page' => $page, 'per_page' => $perPage],
        ];
        if ($isCommission) {
            $result['channels'] = $this->commissionBreakdown('payment_id');
            $result['recipients'] = $this->commissionBreakdown('invite_user_id');
        }
        return $result;
    }

    private function bucketRows(string $dataset, string $aggregates, array $fields): iterable
    {
        $bucketCase = $this->bucketCase(0, count($this->range->buckets) - 1);
        $grouped = $this->query($dataset)->useWritePdo()->selectRaw("{$bucketCase} AS bucket_index, {$aggregates}")
            ->groupBy('bucket_index')->get()->keyBy('bucket_index');
        foreach ($this->range->buckets as $index => $bucket) {
            $group = $grouped->get($index);
            $row = [
                'start' => $this->range->iso($bucket['start']),
                'end' => $this->range->iso($bucket['end']),
                'label' => $bucket['label'],
            ];
            foreach ($fields as $field) {
                $row[$field] = (int) ($group?->{$field} ?? 0);
            }
            yield $row;
        }
    }

    private function commissionBreakdown(string $field): array
    {
        $query = $this->query('commissions')->select($field)->selectRaw(self::COMMISSION_AMOUNTS)->groupBy($field);
        if ($field === 'invite_user_id') {
            $query->whereNotNull($field)->orderByDesc('settled_amount')->orderByDesc('pending_confirmation_order_accrual')->limit(10);
        }
        return $query->orderBy($field)->get()->map(static fn ($row) => [
            $field => $row->{$field} === null ? null : (int) $row->{$field},
            'settled_amount' => (int) $row->settled_amount,
            'pending_confirmation_order_accrual' => (int) $row->pending_confirmation_order_accrual,
        ])->all();
    }

    private function bucketCase(int $left, int $right): string
    {
        if ($left === $right) {
            // A bare integer in GROUP BY can be parsed as a select-list position.
            return "({$left} + 0)";
        }
        $mid = intdiv($left + $right + 1, 2);
        $boundary = $this->range->buckets[$mid]['start'];
        return "CASE WHEN created_at < {$boundary} THEN " . $this->bucketCase($left, $mid - 1)
            . ' ELSE ' . $this->bucketCase($mid, $right) . ' END';
    }

    private function query(string $dataset): Builder
    {
        if ($dataset === 'registrations') {
            return $this->filter(DB::table('v2_user'), 'created_at', 'id', 'invite_user_id');
        }

        $settled = $this->filter(DB::table('v2_commission_log AS log')
            ->leftJoin('v2_order AS orders', 'orders.trade_no', '=', 'log.trade_no'), 'log.created_at', 'log.user_id', 'log.invite_user_id')
            ->select('log.id AS source_id', 'log.created_at', 'log.user_id', 'log.invite_user_id', 'log.trade_no', 'orders.type AS order_type', 'orders.payment_id', 'log.get_amount AS settled_amount')
            ->selectRaw("'settled' AS status, NULL AS pending_confirmation_order_accrual");
        $eligibleOrders = DB::table('v2_order')->whereNotNull('invite_user_id')->where('commission_balance', '>', 0)
            ->where(function (Builder $query) {
                $query->where('status', Order::STATUS_COMPLETED)->whereIn('commission_status', [0, 1])
                    ->orWhere(fn (Builder $query) => $query->where('status', Order::STATUS_PROCESSING)->where('commission_status', 1));
            });
        $pending = $this->filter($eligibleOrders, 'created_at', 'user_id', 'invite_user_id')
            ->select('id AS source_id', 'created_at', 'user_id', 'invite_user_id', 'trade_no', 'type AS order_type', 'payment_id')
            ->selectRaw("NULL AS settled_amount, CASE WHEN commission_status = 0 THEN 'pending_confirmation' ELSE 'processing' END AS status, commission_balance AS pending_confirmation_order_accrual");
        if ($this->commissionType !== null) {
            $settled->where('orders.type', $this->commissionType);
            $pending->where('type', $this->commissionType);
        }
        if ($this->paymentId !== null) {
            $settled->where('orders.payment_id', $this->paymentId);
            $pending->where('payment_id', $this->paymentId);
        }
        return DB::query()->fromSub($settled->unionAll($pending), 'commissions');
    }

    private function filter(Builder $query, string $createdAt, string $userId, string $inviteUserId): Builder
    {
        $query->where($createdAt, '>=', $this->range->start)->where($createdAt, '<', $this->range->end);
        if ($this->userId !== null) {
            $query->where($userId, $this->userId);
        }
        if ($this->inviteUserId !== null) {
            $query->where($inviteUserId, $this->inviteUserId);
        }
        return $query;
    }

    private function orderedRows(string $dataset): Builder
    {
        $query = $this->query($dataset)->orderByDesc('created_at');
        return $dataset === 'registrations' ? $query->select('id', 'email', 'invite_user_id', 'created_at')->orderByDesc('id')
            : $query->orderBy('status')->orderByDesc('source_id');
    }

    private function formatRow(string $dataset, object $row): array
    {
        $common = [
            'created_at' => $this->range->iso((int) $row->created_at),
            'invite_user_id' => $row->invite_user_id === null ? null : (int) $row->invite_user_id,
        ];
        if ($dataset === 'registrations') {
            return $common + [
                'user_id' => (int) $row->id,
                'email' => $row->email,
                'registration_type' => $row->invite_user_id === null ? 'direct' : 'invited',
            ];
        }
        $type = $row->order_type === null ? null : (int) $row->order_type;
        return $common + [
            'source_id' => (int) $row->source_id,
            'status' => $row->status,
            'user_id' => (int) $row->user_id,
            'trade_no' => $row->trade_no,
            'payment_id' => $row->payment_id === null ? null : (int) $row->payment_id,
            'order_type' => $type,
            'order_type_name' => Order::$typeMap[$type] ?? null,
            'settled_amount' => $row->settled_amount === null ? null : (int) $row->settled_amount,
            'pending_confirmation_order_accrual' => $row->pending_confirmation_order_accrual === null ? null : (int) $row->pending_confirmation_order_accrual,
        ];
    }
}
