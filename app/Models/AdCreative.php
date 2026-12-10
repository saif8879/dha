<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdCreative extends Model
{
    use HasFactory;

    protected $table = 'ad_creatives';

    public $timestamps = false;

    protected $fillable = [
        'business_id',
        'generated_asset_id',
        'brand_kit_id',
        'name',
        'headline',
        'primary_text',
        'description',
        'call_to_action',
        'destination_url',
        'provider_creative_id',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'generated_asset_id' => 'integer',
            'brand_kit_id' => 'integer',
            'metadata' => 'array',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function generatedAsset(): BelongsTo
    {
        return $this->belongsTo(GeneratedAsset::class, 'generated_asset_id');
    }

    public function brandKit(): BelongsTo
    {
        return $this->belongsTo(BrandKit::class, 'brand_kit_id');
    }
}
