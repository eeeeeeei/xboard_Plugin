<?php

namespace Plugin\AdminInsights\Jobs;

use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Plugin\AdminInsights\Services\Collector;

class SyncOrders implements ShouldQueue, ShouldBeUnique
{
    use Queueable;

    public int $tries = 5;
    public int $timeout = 60;
    public int $backoff = 10;
    public int $uniqueFor = 600;

    public function __construct(
        public int $lookback,
        public bool $full,
        public int $requestedAt,
    ) {
    }

    public function uniqueId(): string
    {
        return $this->full ? 'orders-full' : 'orders-incremental';
    }

    public function handle(Collector $collector): void
    {
        $deadline = hrtime(true) + 20_000_000_000;

        do {
            if ($collector->syncOrdersBatch($this->lookback, $this->full ? $this->requestedAt : null)) {
                return;
            }
        } while (hrtime(true) < $deadline);
        // The next minute's job resumes the persisted scan.
    }
}
