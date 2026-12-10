<?php

namespace App\Jobs;

use App\Models\MsgKingBulkCampaign;
use App\Models\MsgKingBulkRecipient;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class LaunchMsgKingBulkCampaign implements ShouldBeUniqueUntilProcessing, ShouldQueue
{
    use Queueable;

    public int $uniqueFor = 3600;

    public function __construct(public readonly int $campaignId) {}

    public function uniqueId(): string
    {
        return 'msgking-launch-'.$this->campaignId;
    }

    public function handle(): void
    {
        $campaign = MsgKingBulkCampaign::find($this->campaignId);
        if (! $campaign || ! in_array($campaign->status, ['scheduled', 'queued'], true)) {
            return;
        }
        if ($campaign->scheduled_at?->isFuture()) {
            $this->release(max(1, now()->diffInSeconds($campaign->scheduled_at)));

            return;
        }

        $campaign->update(['status' => 'sending', 'started_at' => $campaign->started_at ?: now(), 'last_error' => null]);
        $perMinute = max(1, (int) config('services.msgking.bulk_per_minute', 30));
        $spacing = 60 / $perMinute;
        $position = 0;
        MsgKingBulkRecipient::where('campaign_id', $campaign->id)
            ->whereIn('status', ['pending', 'failed'])
            ->orderBy('id')
            ->each(function (MsgKingBulkRecipient $recipient) use (&$position, $spacing): void {
                SendMsgKingBulkRecipient::dispatch($recipient->id)
                    ->delay(now()->addSeconds((int) floor($position * $spacing)));
                $position++;
            });
        $campaign->update(['queued_count' => $position]);

        if ($position === 0) {
            $campaign->update(['status' => 'completed', 'completed_at' => now()]);
        }
    }
}
