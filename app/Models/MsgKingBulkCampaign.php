<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class MsgKingBulkCampaign extends Model
{
    protected $table = 'msgking_bulk_campaigns';

    protected $fillable = ['public_id', 'business_id', 'created_by', 'waba_id', 'name', 'message_body', 'status', 'total_recipients', 'queued_count', 'sent_count', 'failed_count', 'scheduled_at', 'started_at', 'completed_at', 'last_error'];

    protected function casts(): array
    {
        return ['scheduled_at' => 'datetime', 'started_at' => 'datetime', 'completed_at' => 'datetime'];
    }

    public function recipients(): HasMany
    {
        return $this->hasMany(MsgKingBulkRecipient::class, 'campaign_id');
    }
}
