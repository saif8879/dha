<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class WhatsappAccount extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'whatsapp_accounts';

    public $timestamps = true;

    protected $fillable = [
        'public_id',
        'business_id',
        'branch_id',
        'provider',
        'waba_id',
        'phone_number_id',
        'display_phone_number',
        'business_account_name',
        'access_token_encrypted',
        'token_expires_at',
        'webhook_secret_encrypted',
        'quality_rating',
        'is_default',
        'messaging_limit',
        'connection_status',
        'connected_by',
        'connected_at',
        'disconnected_at',
        'settings',
    ];

    protected $hidden = [
        'webhook_secret_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'branch_id' => 'integer',
            'token_expires_at' => 'datetime',
            'connected_by' => 'integer',
            'is_default' => 'boolean',
            'connected_at' => 'datetime',
            'disconnected_at' => 'datetime',
            'settings' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function connectedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'connected_by');
    }

}
