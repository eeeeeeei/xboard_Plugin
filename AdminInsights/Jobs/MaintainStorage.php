<?php

namespace Plugin\AdminInsights\Jobs;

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

    public function __construct(
        public bool $pruneOnline,
        public bool $archiveTraffic,
        public int $detailDays,
        public int $replayDays,
    ) {
    }

    public function handle(): void
    {
        try {
            OnlineSnapshots::maintain($this->pruneOnline);
        } finally {
            TrafficArchive::maintain($this->detailDays, $this->replayDays, $this->archiveTraffic);
        }
    }
}
