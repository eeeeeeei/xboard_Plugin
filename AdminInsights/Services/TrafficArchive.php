<?php

namespace Plugin\AdminInsights\Services;

use Closure;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

final class TrafficArchive
{
    public const DEFAULT_DETAIL_DAYS = 14;
    public const DEFAULT_REPLAY_DAYS = 30;
    public const HOUR = 3600;
    public const HOURLY = 'plugin_insight_traffic_hourly';
    public const DETAIL = 'plugin_insight_traffic';
    public const EVENTS = 'plugin_insight_events';
    public const COLUMNS = ['bucket_at', 'node_id', 'protocol', 'user_id', 'u', 'd', 'billed_u', 'billed_d'];

    private const WATERMARKS = 'plugin_insight_traffic_archive';
    private const DAY = 86400;
    private const EVENT_BATCH = 500;

    public static function maintain(int $detailDays, int $replayDays, bool $prune, ?int $now = null): void
    {
        if (!$prune) {
            return;
        }
        if ($detailDays < 1 || $replayDays < 1) {
            throw new InvalidArgumentException('Traffic retention periods must be positive.');
        }

        $now = max(0, $now ?? time());
        $deadline = hrtime(true) + 20_000_000_000;
        $target = self::hour(self::cutoff($now, $detailDays));
        while (hrtime(true) < $deadline && DB::transaction(function () use ($target): bool {
            $before = (int) self::lockForWrite()->archived_before;
            if ($before >= $target) {
                return false;
            }

            $detail = DB::table(self::DETAIL)->where('bucket_at', '>=', $before)->where('bucket_at', '<', $target);
            $first = $detail->min('bucket_at');
            if ($first === null) {
                self::watermarks()->update(['archived_before' => $target]);
                return false;
            }

            // Move one complete occupied hour; the same bounded source supplies both statements.
            $hour = self::hour((int) $first);
            $end = $hour + self::HOUR;
            $source = $detail->where('bucket_at', '>=', $hour)->where('bucket_at', '<', $end);
            DB::table(self::HOURLY)->insertUsing(self::COLUMNS, (clone $source)
                ->selectRaw('? AS bucket_at, node_id, protocol, user_id, SUM(u), SUM(d), SUM(billed_u), SUM(billed_d)', [$hour])
                ->groupBy('node_id', 'protocol', 'user_id'));
            $source->delete();
            self::watermarks()->update(['archived_before' => $end]);
            return $end < $target;
        }, 5)) {
            // Commit and release the lock between hours.
        }

        $cutoff = self::cutoff($now, $replayDays);
        $deadline = hrtime(true) + 10_000_000_000;
        while (hrtime(true) < $deadline && DB::transaction(function () use ($cutoff): bool {
            $before = (int) self::lockForWrite()->replay_before;
            if ($cutoff > $before) {
                $before = $cutoff;
                self::watermarks()->update(['replay_before' => $before]);
            }
            $ids = DB::table(self::EVENTS)->where('received_at', '<', $before)
                ->orderBy('received_at')->limit(self::EVENT_BATCH)->pluck('id');
            if ($ids->isNotEmpty()) {
                DB::table(self::EVENTS)->whereIn('id', $ids)->delete();
            }
            return $ids->count() === self::EVENT_BATCH;
        }, 5)) {
            // The first deletion and replay fence commit together; later batches honor that fence.
        }
    }

    public static function hour(int $timestamp): int
    {
        return intdiv($timestamp, self::HOUR) * self::HOUR;
    }

    public static function lockForWrite(): object
    {
        // Acquire the writer lock before any reads, also on SQLite where FOR UPDATE is ignored.
        self::watermarks()->update(['archived_before' => DB::raw('archived_before')]);
        return self::watermarks()->lockForUpdate()->firstOrFail();
    }

    public static function read(Closure $callback): mixed
    {
        return DB::transaction(fn () => $callback(self::lockForRead()), 5);
    }

    public static function lockForRead(): object
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            self::watermarks()->sharedLock()->firstOrFail();
        }
        // SQLite pins a snapshot here. Elsewhere, the shared lock blocks traffic writers.
        // Read the watermarks in the same non-locking view as traffic under MySQL REPEATABLE READ.
        return self::watermarks()->firstOrFail();
    }

    private static function watermarks(): Builder
    {
        return DB::table(self::WATERMARKS)->where('id', 1);
    }

    private static function cutoff(int $now, int $days): int
    {
        return $days > intdiv($now, self::DAY) ? 0 : $now - $days * self::DAY;
    }
}
