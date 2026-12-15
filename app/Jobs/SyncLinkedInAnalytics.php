<?php

namespace App\Jobs;

use App\Services\LinkedIn\LinkedInAnalyticsService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Reads LinkedIn engagement numbers for one business (only through approved analytics APIs). */
class SyncLinkedInAnalytics implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 600;

    public int $uniqueFor = 900;

    public function __construct(public int $businessId)
    {
        $this->onQueue(PublishLinkedInPost::QUEUE);
    }

    public function uniqueId(): string
    {
        return 'linkedin-analytics-'.$this->businessId;
    }

    public function backoff(): array
    {
        return [300, 1800];
    }

    public function handle(LinkedInAnalyticsService $analytics): void
    {
        $analytics->sync($this->businessId);
    }
}
