<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Ad extends Model
{
    use HasFactory;

    protected $table = 'ads';

    public $timestamps = false;

    protected $fillable = [
        'public_id',
        'business_id',
        'campaign_id',
        'ad_set_id',
        'provider_ad_id',
        'name',
        'creative_id',
        'status',
        'review_status',
        'rejection_reason',
        'published_at',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'campaign_id' => 'integer',
            'ad_set_id' => 'integer',
            'creative_id' => 'integer',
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

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(AdCampaign::class, 'campaign_id');
    }

    public function adSet(): BelongsTo
    {
        return $this->belongsTo(AdSet::class, 'ad_set_id');
    }
}
