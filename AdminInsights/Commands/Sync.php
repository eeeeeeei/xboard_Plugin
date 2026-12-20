<?php

namespace Plugin\AdminInsights\Commands;

use App\Services\Plugin\PluginManager;
use Illuminate\Console\Command;
use Plugin\AdminInsights\Plugin;
use Plugin\AdminInsights\Services\Collector;

class Sync extends Command
{
    protected $signature = 'admin-insights:sync {--full : 执行或续跑全量订单对账}';

    protected $description = '同步运营洞察的订单归档和支付聚合';

    public function handle(Collector $collector, PluginManager $manager): int
    {
        $plugin = $manager->getEnabledPlugins()['admin_insights'] ?? null;

        if (!$plugin instanceof Plugin) {
            $this->error('运营洞察插件未启用。');

            return self::FAILURE;
        }

        $requestedAt = $this->option('full') ? Collector::orderRequestTime() : null;
        while (!$collector->syncOrdersBatch($plugin->orderLookback(), $requestedAt)) {
            // Each batch commits independently, so an interrupted command can resume.
        }

        $this->info('订单归档及支付聚合同步完成。');

        return self::SUCCESS;
    }
}
