<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AiProviderCredential extends Model
{
    use HasFactory;

    protected $table = 'ai_provider_credentials';

    public $timestamps = true;

    protected $fillable = [
        'business_id',
        'provider_id',
        'credential_name',
        'credentials_encrypted',
        'is_platform_default',
        'status',
        'last_verified_at',
        'created_by',
    ];

    protected $hidden = [
        'credentials_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'provider_id' => 'integer',
            'is_platform_default' => 'boolean',
            'last_verified_at' => 'datetime',
            'created_by' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function provider(): BelongsTo
    {
        return $this->belongsTo(AiProvider::class, 'provider_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
