<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdCampaign extends Model
{
    use HasFactory;

    protected $table = 'ad_campaigns';

    public $timestamps = false;

    protected $fillable = [
        'public_id',
        'business_id',
        'branch_id',
        'ad_account_id',
        'provider_campaign_id',
        'name',
        'objective',
        'status',
        'daily_budget_minor',
        'lifetime_budget_minor',
        'currency',
        'starts_at',
        'ends_at',
        'created_by',
        'published_at',
        'last_synced_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'branch_id' => 'integer',
            'ad_account_id' => 'integer',
            'created_by' => 'integer',
            'metadata' => 'array',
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

    public function adAccount(): BelongsTo
    {
        return $this->belongsTo(AdAccount::class, 'ad_account_id');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
