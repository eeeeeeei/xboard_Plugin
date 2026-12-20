<?php

namespace Plugin\AdminInsights\Services;

use Illuminate\Support\Facades\DB;
use RuntimeException;

final class OnlineSnapshots
{
    private const ONLINE = 'plugin_insight_online';
    private const LEGACY = 'plugin_insight_online_users';
    private const BITMAPS = 'plugin_insight_online_bitmaps';
    private const STATE = 'plugin_insight_state';
    private const MAINTENANCE = 'online_bitmap_backfill';
    private const BLOCK_BITS = 256;
    private const BLOCK_BYTES = 32;
    private const RECORD_BYTES = 40;
    private const BATCH = 8;
    private const PRUNE_ROWS = 400;

    // Called inside Collector's sampling transaction, under its existing minute lock.
    public static function sample(int $at, int $window): void
    {
        $blocks = [];
        foreach (DB::table('v2_user')->where('t', '>=', $at - $window)->select('id')->cursor() as $user) {
            self::add($blocks, (int) $user->id);
        }
        DB::table(self::ONLINE)->insert(['bucket_at' => $at, 'user_count' => self::count($blocks)]);
        self::store($at, $blocks, false);
    }

    public static function unique(int $start, int $end): int
    {
        $bitmaps = DB::table(self::BITMAPS)->where('bucket_at', '>=', $start)->where('bucket_at', '<', $end)
            ->selectRaw('NULL AS user_id')->addSelect('payload');
        $legacy = DB::table(self::LEGACY . ' as legacy')
            ->where('legacy.bucket_at', '>=', $start)->where('legacy.bucket_at', '<', $end)
            ->whereNotExists(fn ($query) => $query->selectRaw('1')->from(self::BITMAPS . ' as bitmap')
                ->whereColumn('bitmap.bucket_at', 'legacy.bucket_at'))
            ->select('legacy.user_id')->selectRaw('NULL AS payload')->distinct();

        // A single statement sees either the legacy or the verified bitmap version of each snapshot.
        $union = [];
        foreach ($bitmaps->unionAll($legacy)->cursor() as $row) {
            if ($row->payload === null) {
                self::add($union, (int) $row->user_id);
                continue;
            }
            foreach (self::decode($row->payload) as $block => $bits) {
                $union[$block] = isset($union[$block]) ? $union[$block] | $bits : $bits;
            }
        }

        return self::count($union);
    }

    public static function maintain(bool $pruneLegacy): void
    {
        for ($i = 0; $i < self::BATCH && self::backfillOne(); $i++) {
        }
        if ($pruneLegacy) {
            for ($i = 0; $i < self::BATCH && self::pruneOne(); $i++) {
            }
        }
    }

    private static function backfillOne(): bool
    {
        return DB::transaction(function () {
            $state = self::lockMaintenance();
            $snapshot = DB::table(self::ONLINE . ' as snapshot')
                ->leftJoin(self::BITMAPS . ' as bitmap', 'bitmap.bucket_at', '=', 'snapshot.bucket_at')
                ->where('snapshot.bucket_at', '>', (int) $state->value)
                ->orderBy('snapshot.bucket_at')
                ->first(['snapshot.bucket_at', 'snapshot.user_count', 'bitmap.bucket_at as encoded_at']);
            if ($snapshot === null) {
                return false;
            }

            $at = (int) $snapshot->bucket_at;
            if ($snapshot->encoded_at === null) {
                $blocks = [];
                foreach (DB::table(self::LEGACY)->where('bucket_at', $at)->select('user_id')->cursor() as $row) {
                    self::add($blocks, (int) $row->user_id);
                }
                if (self::count($blocks) !== (int) $snapshot->user_count) {
                    throw new RuntimeException("Online snapshot member count mismatch at {$at}.");
                }

                self::store($at, $blocks, $blocks !== []);
                $stored = DB::table(self::BITMAPS)->where('bucket_at', $at)->value('payload');
                if (iterator_to_array(self::decode($stored)) !== $blocks) {
                    throw new RuntimeException("Online snapshot bitmap verification failed at {$at}.");
                }
            }
            DB::table(self::STATE)->where('key', self::MAINTENANCE)->update(['value' => (string) $at]);

            return true;
        }, 5);
    }

    private static function pruneOne(): bool
    {
        return DB::transaction(function () {
            self::lockMaintenance();
            $at = DB::table(self::BITMAPS)->where('legacy_pending', true)->orderBy('bucket_at')->value('bucket_at');
            if ($at === null) {
                return false;
            }

            $legacy = DB::table(self::LEGACY)->where('bucket_at', $at);
            $ids = (clone $legacy)->orderBy('user_id')->limit(self::PRUNE_ROWS)->pluck('user_id');
            $legacy->whereIn('user_id', $ids)->delete();
            if ($ids->count() < self::PRUNE_ROWS) {
                DB::table(self::BITMAPS)->where('bucket_at', $at)->update(['legacy_pending' => false]);
            }

            return true;
        }, 5);
    }

    private static function lockMaintenance(): object
    {
        $state = DB::table(self::STATE)->where('key', self::MAINTENANCE);
        // The no-op write locks the state row on MySQL and acquires the SQLite write lock.
        $state->update(['value' => DB::raw('value')]);

        return $state->first();
    }

    private static function add(array &$blocks, int $id): void
    {
        if ($id < 0) {
            throw new RuntimeException('Invalid online snapshot user ID.');
        }
        $block = intdiv($id, self::BLOCK_BITS);
        $offset = $id % self::BLOCK_BITS;
        $byte = intdiv($offset, 8);
        $blocks[$block] ??= str_repeat("\0", self::BLOCK_BYTES);
        $blocks[$block][$byte] = chr(ord($blocks[$block][$byte]) | (1 << ($offset % 8)));
    }

    private static function count(array $blocks): int
    {
        static $popcount;
        $popcount ??= array_map(fn ($byte) => substr_count(decbin($byte), '1'), range(0, 255));

        $count = 0;
        foreach ($blocks as $bits) {
            for ($i = 0; $i < self::BLOCK_BYTES; $i++) {
                $count += $popcount[ord($bits[$i])];
            }
        }

        return $count;
    }

    private static function store(int $at, array &$blocks, bool $legacyPending): void
    {
        ksort($blocks, SORT_NUMERIC);
        $raw = '';
        foreach ($blocks as $block => $bits) {
            $raw .= pack('J', $block) . $bits;
        }
        $compressed = gzcompress($raw);
        if ($compressed === false) {
            throw new RuntimeException('Unable to compress online snapshot bitmap.');
        }
        DB::table(self::BITMAPS)->insert([
            'bucket_at' => $at,
            'payload' => base64_encode($compressed),
            'legacy_pending' => $legacyPending,
        ]);
    }

    private static function decode(string $payload): iterable
    {
        $compressed = base64_decode($payload, true);
        $raw = $compressed === false ? false : @gzuncompress($compressed);
        if ($raw === false || strlen($raw) % self::RECORD_BYTES !== 0) {
            throw new RuntimeException('Invalid online snapshot bitmap.');
        }

        $previous = -1;
        for ($offset = 0, $length = strlen($raw); $offset < $length; $offset += self::RECORD_BYTES) {
            $block = unpack('J', $raw, $offset)[1];
            if ($block <= $previous || $block > intdiv(PHP_INT_MAX, self::BLOCK_BITS)) {
                throw new RuntimeException('Invalid online snapshot bitmap block.');
            }
            $previous = $block;
            yield $block => substr($raw, $offset + 8, self::BLOCK_BYTES);
        }
    }
}
