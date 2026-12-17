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

    public function __construct(public readonly int $campaignId)
    {
        // The sync driver ignores recipient delays and would send the entire list inline.
        if (config('queue.default') === 'sync') {
            $this->onConnection('database');
        }
    }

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

        $claimed = MsgKingBulkCampaign::whereKey($campaign->id)->whereIn('status', ['scheduled', 'queued'])
            ->update(['status' => 'sending', 'started_at' => $campaign->started_at ?: now(), 'last_error' => null]);
        if (! $claimed) {
            return;
        }
        $perMinute = max(1, (int) config('services.msgking.bulk_per_minute', 30));
        $spacing = 60 / $perMinute;
        $position = 0;
        MsgKingBulkRecipient::where('campaign_id', $campaign->id)
            ->whereIn('status', ['pending', 'failed'])
            ->orderBy('id')
            ->each(function (MsgKingBulkRecipient $recipient) use (&$position, $spacing): void {
                SendMsgKingBulkRecipient::dispatch($recipient->id)
                    ->onConnection($this->connection)
                    ->delay(now()->addSeconds((int) floor($position * $spacing)));
                $position++;
            });
        $campaign->update(['queued_count' => $position]);

        if ($position === 0) {
            $campaign->update(['status' => 'completed', 'completed_at' => now()]);
        }
    }
}
