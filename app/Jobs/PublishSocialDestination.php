<?php

namespace App\Jobs;

use App\Services\Social\SocialPublisher;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;

/**
 * Publishes one Instagram or Threads destination, one step at a time (see SocialPublisher).
 * Runs on its own "social" queue; routes/console.php starts a short worker for it whenever jobs are waiting.
 * A lock per destination stops two copies from working on it at once; social:dispatch picks up lost jobs.
 */
class PublishSocialDestination implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public const QUEUE = 'social';

    public int $timeout = 600;

    public int $uniqueFor = 1800;

    public function __construct(public int $destinationId)
    {
        $this->onQueue(self::QUEUE);
    }

    /** Waiting for media processing releases the job many times, so the limit is a time window, not a count. */
    public function retryUntil(): \DateTimeInterface
    {
        return now()->addHours(26);
    }

    public function uniqueId(): string
    {
        return 'social-destination-'.$this->destinationId;
    }

    public function handle(SocialPublisher $publisher): void
    {
        $lock = Cache::lock('social-destination-run-'.$this->destinationId, $this->timeout + 60);
        if (! $lock->get()) {
            // Another copy is working on it; the recovery in social:dispatch picks it up later if needed.
            return;
        }
        try {
            $delay = $publisher->run($this->destinationId);
        } finally {
            $lock->release();
        }
        if ($delay !== null) {
            $this->release($delay);
        }
    }
}
