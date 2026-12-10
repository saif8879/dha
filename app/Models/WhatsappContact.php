<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WhatsappContact extends Model
{
    use HasFactory;

    protected $table = 'whatsapp_contacts';

    public $timestamps = true;

    protected $fillable = [
        'business_id',
        'whatsapp_account_id',
        'customer_id',
        'lead_id',
        'wa_id',
        'profile_name',
        'profile_picture_url',
        'profile_picture_synced_at',
        'mobile',
        'last_message_at',
        'is_blocked',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'whatsapp_account_id' => 'integer',
            'customer_id' => 'integer',
            'lead_id' => 'integer',
            'last_message_at' => 'datetime',
            'profile_picture_synced_at' => 'datetime',
            'is_blocked' => 'boolean',
            'metadata' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function whatsappAccount(): BelongsTo
    {
        return $this->belongsTo(WhatsappAccount::class, 'whatsapp_account_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }
}
