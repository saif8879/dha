<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BusinessSocialLink extends Model
{
    use HasFactory;

    protected $table = 'business_social_links';

    public $timestamps = true;

    protected $fillable = [
        'business_id',
        'platform',
        'url',
        'username',
        'is_verified',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'is_verified' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }
}
