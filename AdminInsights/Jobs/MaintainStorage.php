<?php

namespace Plugin\AdminInsights\Jobs;

use App\Models\Plugin;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Plugin\AdminInsights\Services\OnlineSnapshots;
use Plugin\AdminInsights\Services\TrafficArchive;

final class MaintainStorage implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    public int $tries = 1;
    public int $timeout = 60;
    public int $uniqueFor = 600;

    public function handle(): void
    {
        // 读取主库，不使用派发时的配置或报表缓存。
        $plugin = Plugin::query()->useWritePdo()->where('code', 'admin_insights')
            ->where('is_enabled', true)->first(['config']);
        if ($plugin === null) {
            return;
        }

        $config = json_decode($plugin->config ?? '', true);
        $config = is_array($config) ? $config : [];
        $pruneOnline = filter_var($config['prune_legacy_online'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $archiveTraffic = filter_var($config['archive_traffic'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $configuredDetailDays = filter_var($config['traffic_detail_days'] ?? null, FILTER_VALIDATE_INT);
        $configuredReplayDays = filter_var($config['traffic_replay_days'] ?? null, FILTER_VALIDATE_INT);
        $detailDays = max(1, $configuredDetailDays === false ? TrafficArchive::DEFAULT_DETAIL_DAYS : $configuredDetailDays);
        $replayDays = max($detailDays, $configuredReplayDays === false ? TrafficArchive::DEFAULT_REPLAY_DAYS : $configuredReplayDays);

        try {
            OnlineSnapshots::maintain($pruneOnline);
        } finally {
            TrafficArchive::maintain($detailDays, $replayDays, $archiveTraffic);
        }
    }
}
