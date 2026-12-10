<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdLeadEvent extends Model
{
    use HasFactory;

    protected $table = 'ad_lead_events';

    public $timestamps = false;

    protected $fillable = [
        'business_id',
        'provider',
        'provider_event_id',
        'provider_form_id',
        'provider_lead_id',
        'payload',
        'processing_status',
        'lead_id',
        'received_at',
        'processed_at',
        'error_message',
    ];

    protected $hidden = [
        'payload',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'payload' => 'array',
            'lead_id' => 'integer',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }
}
