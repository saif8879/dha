<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdInsightDaily extends Model
{
    use HasFactory;

    protected $table = 'ad_insights_daily';

    public $timestamps = false;

    protected $fillable = [
        'business_id',
        'campaign_id',
        'ad_set_id',
        'ad_id',
        'insight_date',
        'impressions',
        'reach',
        'clicks',
        'spend_minor',
        'leads',
        'conversions',
        'revenue_minor',
        'currency',
        'metrics',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'campaign_id' => 'integer',
            'ad_set_id' => 'integer',
            'ad_id' => 'integer',
            'insight_date' => 'date',
            'impressions' => 'integer',
            'reach' => 'integer',
            'clicks' => 'integer',
            'spend_minor' => 'integer',
            'leads' => 'integer',
            'conversions' => 'integer',
            'revenue_minor' => 'integer',
            'metrics' => 'array',
        ];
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

    public function ad(): BelongsTo
    {
        return $this->belongsTo(Ad::class, 'ad_id');
    }
}
