<?php

namespace App\Jobs;

use App\Models\SocialWebhookEvent;
use App\Services\Social\SocialWebhookService;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;

/** Handles one stored Instagram or Threads webhook item (message, comment, reply or mention). */
class ProcessSocialWebhookEvent implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public int $timeout = 120;

    public int $uniqueFor = 600;

    public function __construct(public int $eventId)
    {
        $this->onQueue(PublishSocialDestination::QUEUE);
    }

    public function uniqueId(): string
    {
        return 'social-webhook-'.$this->eventId;
    }

    public function backoff(): array
    {
        return [30, 120];
    }

    public function handle(SocialWebhookService $webhooks): void
    {
        $event = SocialWebhookEvent::find($this->eventId);
        if ($event) {
            $webhooks->process($event);
        }
    }

    public function failed(\Throwable $e): void
    {
        SocialWebhookEvent::whereKey($this->eventId)->update(['status' => 'failed', 'error' => Str::limit(class_basename($e).': '.$e->getMessage(), 490)]);
    }
}
