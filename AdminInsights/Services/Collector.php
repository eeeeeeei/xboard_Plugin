<?php

namespace Plugin\AdminInsights\Services;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class Collector
{
    private const STATE = 'plugin_insight_state';
    private const ORDERS = 'plugin_insight_orders';
    private const PAYMENTS = 'plugin_insight_payments';
    private const PAID = [1, 3, 4];
    private const BATCH = 100;

    public function collectTraffic(string $id, int $at, int $node, string $protocol, float $rate, array $traffic): void
    {
        DB::transaction(function () use ($id, $at, $node, $protocol, $rate, $traffic) {
            $watermarks = TrafficArchive::lockForWrite();
            if ($at < (int) $watermarks->replay_before
                || !DB::table(TrafficArchive::EVENTS)->insertOrIgnore(['id' => $id, 'received_at' => $at])) {
                return;
            }
            $archived = $at < (int) $watermarks->archived_before;
            $table = $archived ? TrafficArchive::HOURLY : TrafficArchive::DETAIL;
            $bucket = $archived ? TrafficArchive::hour($at) : $at;

            ksort($traffic, SORT_NUMERIC);
            foreach ($traffic as $user => $directions) {
                $user = filter_var($user, FILTER_VALIDATE_INT);
                if ($user <= 0 || !is_array($directions)) {
                    continue;
                }
                $u = $directions[0] ?? null;
                $d = $directions[1] ?? null;
                if (!is_numeric($u) || !is_numeric($d)) {
                    continue;
                }

                $key = ['bucket_at' => $bucket, 'node_id' => $node, 'protocol' => $protocol, 'user_id' => $user];
                $bytes = [
                    'u' => $this->bytes($u),
                    'd' => $this->bytes($d),
                    'billed_u' => $this->bytes(max(0, $u) * $rate),
                    'billed_d' => $this->bytes(max(0, $d) * $rate),
                ];
                if (!DB::table($table)->insertOrIgnore($key + $bytes)) {
                    DB::table($table)->where($key)->incrementEach($bytes);
                }
            }

            $latest = DB::table(self::STATE)->where('key', 'traffic_received_at')->lockForUpdate()->value('value');
            if ($at > (int) $latest) {
                $this->writeState('traffic_received_at', $at);
            }
        }, 5);
    }

    public function sampleOnline(int $window): void
    {
        DB::transaction(function () use ($window) {
            $this->lockState('online_sampled_at');
            $at = time();
            if (intdiv($this->state('online_sampled_at') ?? 0, 60) >= intdiv($at, 60)) {
                return;
            }

            OnlineSnapshots::sample($at, $window);
            $this->writeState('online_sampled_at', $at);
        }, 5);
    }

    public static function orderRequestTime(): int
    {
        return (int) (microtime(true) * 1_000_000);
    }

    // Returns true once the shared scan finishes; each call commits at most one batch.
    public function syncOrdersBatch(int $lookback, ?int $fullRequestedAt = null): bool
    {
        return DB::transaction(function () use ($lookback, $fullRequestedAt) {
            $this->lockState('orders_lock');
            $scan = $this->state('orders_scan');
            $watermark = $this->state('orders_watermark');
            $needsFull = $fullRequestedAt !== null
                && $fullRequestedAt > ($this->state('orders_full_started_at') ?? -1);

            if ($scan === null || ($needsFull && $scan['phase'] === 'incremental')) {
                $phase = $needsFull || $watermark === null ? 'full' : 'incremental';
                $scan = [
                    'phase' => $phase,
                    'at' => time(),
                    'id' => 0,
                    'updated_at' => max(0, ($watermark ?? 0) - $lookback),
                ];
                if ($phase === 'full') {
                    $this->writeState('orders_full_started_at', max(self::orderRequestTime(), $fullRequestedAt ?? 0));
                    $scan['max_id'] = (int) DB::table('v2_order')->max('id');
                }
            } elseif ($needsFull) {
                // An in-progress full scan is resumed rather than restarting from zero.
                $this->writeState('orders_full_started_at', $fullRequestedAt);
            }

            if ($scan['phase'] === 'prune') {
                $ids = DB::table(self::ORDERS)->where('order_id', '>', $scan['id'])
                    ->where('order_id', '<=', $scan['max_id'])->orderBy('order_id')->limit(self::BATCH)->pluck('order_id');
                if ($ids->isNotEmpty()) {
                    $existing = DB::table('v2_order')->whereIn('id', $ids)->pluck('id');
                    $this->replaceOrders([], $ids->diff($existing)->all());
                    $scan['id'] = (int) $ids->last();
                    $this->writeState('orders_scan', $scan);
                    return false;
                }
            } else {
                $query = DB::table('v2_order')->select([
                    'id', 'user_id', 'plan_id', 'created_at', 'paid_at', 'status',
                    'total_amount', 'balance_amount', 'handling_amount', 'updated_at',
                ])->limit(self::BATCH);
                if ($scan['phase'] === 'incremental') {
                    $query->where('updated_at', '<=', $scan['at'])
                        ->where(function (Builder $query) use ($scan) {
                            $query->where('updated_at', '>', $scan['updated_at'])
                                ->orWhere(fn (Builder $query) => $query->where('updated_at', $scan['updated_at'])->where('id', '>', $scan['id']));
                        })->orderBy('updated_at')->orderBy('id');
                } else {
                    $query->where('id', '>', $scan['id'])->where('id', '<=', $scan['max_id'])->orderBy('id');
                }

                $rows = $query->get();
                if ($rows->isNotEmpty()) {
                    $archives = $rows->map(fn ($row) => [
                        'order_id' => (int) $row->id,
                        'user_id' => (int) $row->user_id,
                        'plan_id' => (int) $row->plan_id,
                        'created_at' => (int) $row->created_at,
                        'paid_at' => $row->paid_at === null ? null : (int) $row->paid_at,
                        'status' => (int) $row->status,
                        'total_amount' => (int) $row->total_amount,
                        'balance_amount' => (int) $row->balance_amount,
                        'handling_amount' => (int) $row->handling_amount,
                    ])->all();
                    $this->replaceOrders($archives);
                    $scan['id'] = (int) $rows->last()->id;
                    $scan['updated_at'] = (int) $rows->last()->updated_at;
                    $this->writeState('orders_scan', $scan);
                    return false;
                }
                if ($scan['phase'] === 'full') {
                    $scan['phase'] = 'prune';
                    $scan['id'] = 0;
                    $scan['max_id'] = (int) DB::table(self::ORDERS)->max('order_id');
                    $this->writeState('orders_scan', $scan);
                    return false;
                }
            }

            $this->writeState('orders_watermark', $scan['at']);
            $this->writeState('orders_synced_at', time());
            $this->writeState('orders_scan', null);
            return true;
        }, 5);
    }

    private function replaceOrders(array $rows, array $deleted = []): void
    {
        $ids = array_merge(array_column($rows, 'order_id'), $deleted);
        if ($ids === []) {
            return;
        }
        $previous = DB::table(self::ORDERS)->whereIn('order_id', $ids)->get()->keyBy('order_id');
        $changed = array_filter($rows, function (array $row) use ($previous) {
            $old = $previous->get($row['order_id']);
            // Do not collapse a missing payment timestamp and an actual timestamp of zero.
            return !$old || ($old->paid_at === null) !== ($row['paid_at'] === null) || (array) $old != $row;
        });
        $buckets = [];
        foreach (array_merge(array_column($changed, 'order_id'), $deleted) as $id) {
            $this->addPaymentBucket($buckets, (array) $previous->get($id));
        }
        foreach ($changed as $row) {
            $this->addPaymentBucket($buckets, $row);
        }

        DB::table(self::ORDERS)->upsert($changed, ['order_id'], [
            'user_id', 'plan_id', 'created_at', 'paid_at', 'status', 'total_amount', 'balance_amount', 'handling_amount',
        ]);
        if ($deleted !== []) {
            DB::table(self::ORDERS)->whereIn('order_id', $deleted)->delete();
        }

        foreach ($buckets as $key) {
            $totals = DB::table(self::ORDERS)->where([
                'paid_at' => $key['bucket_at'], 'user_id' => $key['user_id'], 'plan_id' => $key['plan_id'],
            ])->whereIn('status', self::PAID)
                ->selectRaw('COUNT(*) AS order_count, SUM(total_amount) AS total_amount, SUM(balance_amount) AS balance_amount, SUM(handling_amount) AS handling_amount')
                ->first();
            if ((int) $totals->order_count === 0) {
                DB::table(self::PAYMENTS)->where($key)->delete();
            } else {
                DB::table(self::PAYMENTS)->upsert([$key + (array) $totals], array_keys($key), [
                    'order_count', 'total_amount', 'balance_amount', 'handling_amount',
                ]);
            }
        }
    }

    private function addPaymentBucket(array &$buckets, array $row): void
    {
        if (!isset($row['paid_at']) || !in_array((int) $row['status'], self::PAID, true)) {
            return;
        }
        $key = ['bucket_at' => $row['paid_at'], 'user_id' => $row['user_id'], 'plan_id' => $row['plan_id']];
        $buckets[implode(':', $key)] = $key;
    }

    private function bytes(int|float|string $value): int
    {
        if ($value <= 0 || is_nan((float) $value)) {
            return 0;
        }
        return $value >= PHP_INT_MAX ? PHP_INT_MAX : intval($value);
    }

    private function lockState(string $key): void
    {
        // A write to an existing row acquires a transaction-scoped lock, including on SQLite.
        DB::table(self::STATE)->where('key', $key)->update(['value' => DB::raw('value')]);
    }

    private function state(string $key): mixed
    {
        $value = DB::table(self::STATE)->where('key', $key)->value('value');
        return $value === null ? null : json_decode($value, true, 512, JSON_THROW_ON_ERROR);
    }

    private function writeState(string $key, mixed $value): void
    {
        DB::table(self::STATE)->upsert(
            [['key' => $key, 'value' => json_encode($value, JSON_THROW_ON_ERROR)]],
            ['key'],
            ['value'],
        );
    }
}
