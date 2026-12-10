<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class WhatsappWebhookEvent extends Model
{
    use HasFactory;

    protected $table = 'whatsapp_webhook_events';

    public $timestamps = true;

    protected $fillable = [
        'provider',
        'event_id',
        'phone_number_id',
        'event_type',
        'signature_valid',
        'payload',
        'processing_status',
        'attempts',
        'processed_at',
        'error_message',
    ];

    protected $hidden = [
        'payload',
    ];

    protected function casts(): array
    {
        return [
            'signature_valid' => 'boolean',
            'payload' => 'array',
            'attempts' => 'integer',
            'processed_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }
}
