<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdSet extends Model
{
    use HasFactory;

    protected $table = 'ad_sets';

    public $timestamps = false;

    protected $fillable = [
        'campaign_id',
        'provider_ad_set_id',
        'name',
        'optimization_goal',
        'billing_event',
        'budget_minor',
        'targeting',
        'starts_at',
        'ends_at',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'campaign_id' => 'integer',
            'targeting' => 'array',
        ];
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(AdCampaign::class, 'campaign_id');
    }
}
