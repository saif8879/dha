<?php

namespace App\Jobs;

use App\Models\MsgKingBulkCampaign;
use App\Models\MsgKingBulkRecipient;
use App\Services\WhatsApp\MsgKingApiGateway;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Throwable;

class SendMsgKingBulkRecipient implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public readonly int $recipientId) {}

    public function backoff(): array
    {
        return [60, 300];
    }

    public function handle(MsgKingApiGateway $gateway): void
    {
        $recipient = MsgKingBulkRecipient::with('campaign')->find($this->recipientId);
        if (! $recipient || ! $recipient->campaign || $recipient->status === 'sent') {
            return;
        }
        // Acceptable Use Policy: a number that asked to stop (replied STOP, or marked opted out) gets no campaign message.
        if (app(\App\Services\WhatsApp\WhatsAppOptOuts::class)->isOptedOut((int) $recipient->campaign->business_id, $recipient->phone_number)) {
            $recipient->update(['status' => 'skipped', 'error' => 'Not sent: this number asked to stop receiving messages.']);
            $this->refreshCampaign($recipient->campaign_id);

            return;
        }

        $recipient->update(['status' => 'sending', 'attempts' => DB::raw('attempts + 1'), 'error' => null]);
        try {
            $response = $gateway->sendMessage(
                $recipient->campaign->business_id,
                $recipient->campaign->waba_id,
                $recipient->phone_number,
                $recipient->campaign->message_body,
                $recipient->idempotency_key,
            );
            $recipient->update([
                'status' => 'sent',
                'provider_message_id' => (string) (data_get($response, 'message_id') ?: data_get($response, 'data.message_id') ?: data_get($response, 'id') ?: ''),
                'provider_response' => $response,
                'sent_at' => now(),
                'error' => null,
            ]);
        } catch (Throwable $exception) {
            $recipient->update(['status' => 'retrying', 'error' => Str::limit($exception->getMessage(), 2000, '')]);
            $this->refreshCampaign($recipient->campaign_id, $exception->getMessage());
            throw $exception;
        }
        $this->refreshCampaign($recipient->campaign_id);
    }

    public function failed(Throwable $exception): void
    {
        $recipient = MsgKingBulkRecipient::find($this->recipientId);
        if ($recipient && $recipient->status !== 'sent') {
            $recipient->update(['status' => 'failed', 'error' => Str::limit($exception->getMessage(), 2000, '')]);
            $this->refreshCampaign($recipient->campaign_id, $exception->getMessage());
        }
    }

    private function refreshCampaign(int $campaignId, ?string $error = null): void
    {
        DB::transaction(function () use ($campaignId, $error): void {
            $campaign = MsgKingBulkCampaign::lockForUpdate()->find($campaignId);
            if ($campaign) {
                $this->updateCounts($campaign, $error);
            }
        });
    }

    private function updateCounts(MsgKingBulkCampaign $campaign, ?string $error): void
    {
        $counts = $campaign->recipients()
            ->selectRaw("SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) AS sent_count")
            ->selectRaw("SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) AS failed_count")
            ->selectRaw("SUM(CASE WHEN status IN ('pending','sending','retrying') THEN 1 ELSE 0 END) AS open_count")
            ->first();
        $updates = [
            'sent_count' => (int) $counts->sent_count,
            'failed_count' => (int) $counts->failed_count,
            'last_error' => $error ? Str::limit($error, 2000, '') : ($counts->failed_count ? $campaign->last_error : null),
        ];
        if ((int) $counts->open_count === 0) {
            $updates['status'] = (int) $counts->failed_count > 0 ? 'completed_with_errors' : 'completed';
            $updates['completed_at'] = now();
        }
        $campaign->update($updates);
    }
}
