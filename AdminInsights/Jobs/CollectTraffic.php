<?php

namespace Plugin\AdminInsights\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Plugin\AdminInsights\Services\Collector;

class CollectTraffic implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;
    public int $timeout = 60;
    public int $backoff = 10;

    public function __construct(
        public string $eventId,
        public int $receivedAt,
        public int $nodeId,
        public string $protocol,
        public float $rate,
        public array $traffic,
    ) {
    }

    public function handle(Collector $collector): void
    {
        $collector->collectTraffic($this->eventId, $this->receivedAt, $this->nodeId, $this->protocol, $this->rate, $this->traffic);
    }
}
