<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MsgKingBulkRecipient extends Model
{
    protected $table = 'msgking_bulk_recipients';

    protected $fillable = ['campaign_id', 'phone_number', 'status', 'delivery_status', 'idempotency_key', 'provider_message_id', 'attempts', 'sent_at', 'delivered_at', 'read_at', 'error', 'provider_response'];

    protected function casts(): array
    {
        return ['sent_at' => 'datetime', 'delivered_at' => 'datetime', 'read_at' => 'datetime', 'provider_response' => 'array'];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(MsgKingBulkCampaign::class, 'campaign_id');
    }
}
