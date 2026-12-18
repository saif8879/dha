<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MsgKingBulkCampaign extends Model
{
    protected $table = 'msgking_bulk_campaigns';

    protected $fillable = ['public_id', 'business_id', 'created_by', 'waba_id', 'name', 'message_body', 'status', 'total_recipients', 'queued_count', 'sent_count', 'delivered_count', 'read_count', 'failed_count', 'skipped_count', 'scheduled_at', 'started_at', 'completed_at', 'last_error'];

    protected function casts(): array
    {
        return ['scheduled_at' => 'datetime', 'started_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(MsgKingBulkRecipient::class, 'campaign_id');
    }

    /**
     * Count the broadcast again from its recipients: sent, delivered, read, failed and skipped.
     * Once no recipient is waiting to be sent, the broadcast is marked finished.
     */
    public static function refreshCounts(int $campaignId, ?string $error = null): void
    {
        DB::transaction(function () use ($campaignId, $error): void {
            $campaign = self::lockForUpdate()->find($campaignId);
            if (! $campaign) {
                return;
            }
            $counts = $campaign->recipients()
                ->selectRaw("SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) AS sent_count")
                ->selectRaw("SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) AS failed_count")
                ->selectRaw("SUM(CASE WHEN status IN ('pending','sending','retrying') THEN 1 ELSE 0 END) AS open_count")
                ->selectRaw("SUM(CASE WHEN delivery_status IN ('delivered','read') THEN 1 ELSE 0 END) AS delivered_count")
                ->selectRaw("SUM(CASE WHEN delivery_status = 'read' THEN 1 ELSE 0 END) AS read_count")
                ->selectRaw("SUM(CASE WHEN status = 'skipped' THEN 1 ELSE 0 END) AS skipped_count")
                ->first();
            $updates = [
                'sent_count' => (int) $counts->sent_count,
                'failed_count' => (int) $counts->failed_count,
                'skipped_count' => (int) $counts->skipped_count,
                'delivered_count' => (int) $counts->delivered_count,
                'read_count' => (int) $counts->read_count,
                'last_error' => $error ? Str::limit($error, 2000, '') : ($counts->failed_count ? $campaign->last_error : null),
            ];
            if ((int) $counts->open_count === 0) {
                $updates['status'] = (int) $counts->failed_count > 0 ? 'completed_with_errors' : 'completed';
                $updates['completed_at'] = $campaign->completed_at ?? now();
            }
            $campaign->update($updates);
        });
    }
}
