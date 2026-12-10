<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BrandKit extends Model
{
    use HasFactory;

    protected $table = 'brand_kits';

    public $timestamps = true;

    protected $fillable = [
        'business_id',
        'name',
        'logo_path',
        'primary_color',
        'secondary_color',
        'accent_color',
        'font_heading',
        'font_body',
        'tone_of_voice',
        'brand_rules',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'brand_rules' => 'array',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }
}
