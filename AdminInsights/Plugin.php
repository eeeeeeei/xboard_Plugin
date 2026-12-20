<?php

namespace Plugin\AdminInsights;

use App\Services\Plugin\AbstractPlugin;
use DateTimeZone;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Plugin\AdminInsights\Jobs\CollectTraffic;
use Plugin\AdminInsights\Jobs\MaintainStorage;
use Plugin\AdminInsights\Jobs\SyncOrders;
use Plugin\AdminInsights\Services\Collector;
use Plugin\AdminInsights\Services\TrafficArchive;
use RuntimeException;
use Throwable;

class Plugin extends AbstractPlugin
{
    public function boot(): void
    {
        $this->filter('traffic.before_process', function (mixed $payload): mixed {
            $receivedAt = time();

            try {
                if (!is_array($payload)) {
                    return $payload;
                }

                $server = $payload[0] ?? null;
                $protocol = $payload[1] ?? null;
                $traffic = $payload[2] ?? null;
                $nodeId = is_array($server) ? filter_var($server['id'] ?? null, FILTER_VALIDATE_INT) : false;
                $rate = is_array($server) ? ($server['rate'] ?? 1) : 1;

                if ($nodeId > 0 && is_string($protocol) && preg_match('/\A[a-z0-9_-]{1,32}\z/i', $protocol)
                    && is_array($traffic) && $traffic !== [] && is_numeric($rate) && is_finite((float) $rate)) {
                    [$connection, $queue] = $this->queueSettings();
                    Bus::dispatch((new CollectTraffic(
                        (string) Str::uuid(),
                        $receivedAt,
                        $nodeId,
                        strtolower($protocol),
                        max(0.0, (float) $rate),
                        $traffic,
                    ))->onConnection($connection)->onQueue($queue));
                }
            } catch (Throwable $exception) {
                try {
                    Log::warning('运营洞察：流量旁路入队失败', ['exception_type' => $exception::class]);
                } catch (Throwable) {
                    // 日志服务失败也不能影响节点上报。
                }
            }

            return $payload;
        }, PHP_INT_MAX);
    }

    public function schedule(Schedule $schedule): void
    {
        $schedule->call(function () {
            app(Collector::class)->sampleOnline(max(1, (int) $this->getConfig('online_window_seconds', 600)));
        })->name('admin-insights:online')->everyMinute();

        $schedule->call(fn () => $this->dispatchOrderSync(true))
            ->name('admin-insights:orders-full')->dailyAt('03:10')->timezone($this->reportTimezone())->onOneServer();
        $schedule->call(fn () => $this->dispatchOrderSync(false))
            ->name('admin-insights:orders-incremental')->everyMinute()->onOneServer();
        $schedule->call(fn () => $this->dispatchStorageMaintenance())
            ->name('admin-insights:storage')->everyMinute()->onOneServer();
    }

    private function dispatchStorageMaintenance(): void
    {
        [$connection, $queue] = $this->queueSettings();
        $detailDays = max(1, (int) $this->getConfig('traffic_detail_days', TrafficArchive::DEFAULT_DETAIL_DAYS));
        $replayDays = max($detailDays, (int) $this->getConfig('traffic_replay_days', TrafficArchive::DEFAULT_REPLAY_DAYS));
        MaintainStorage::dispatch(
            (bool) $this->getConfig('prune_legacy_online', false),
            (bool) $this->getConfig('archive_traffic', false),
            $detailDays,
            $replayDays,
        )->onConnection($connection)->onQueue($queue);
    }

    public function orderLookback(): int
    {
        return max(1, (int) $this->getConfig('lookback_seconds', 300));
    }

    private function dispatchOrderSync(bool $full): void
    {
        [$connection, $queue] = $this->queueSettings();
        // PendingDispatch 获取 ShouldBeUnique 锁；直接调用 Bus::dispatch 不会获取。
        SyncOrders::dispatch($this->orderLookback(), $full, Collector::orderRequestTime())->onConnection($connection)->onQueue($queue);
    }

    private function queueSettings(): array
    {
        $connection = trim((string) $this->getConfig('queue_connection', 'redis'));
        $queue = trim((string) $this->getConfig('queue_name', 'admin-insights'));
        $connections = config('queue.connections', []);
        $driver = $connections[$connection]['driver'] ?? null;

        if ($connection === 'sync' || !in_array($driver, ['redis', 'database', 'sqs', 'beanstalkd'], true) || $queue === '') {
            throw new RuntimeException('运营洞察必须配置有效的异步队列连接和队列名称。');
        }

        return [$connection, $queue];
    }

    private function reportTimezone(): string
    {
        $timezone = (string) $this->getConfig('timezone', 'Asia/Shanghai');

        return in_array($timezone, DateTimeZone::listIdentifiers(DateTimeZone::ALL_WITH_BC), true)
            ? $timezone
            : 'Asia/Shanghai';
    }
}
