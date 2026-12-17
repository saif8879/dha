<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Content written once and sent to one or more Instagram / Threads destinations. */
class SocialPost extends Model
{
    public const STATUSES = ['draft', 'scheduled', 'queued', 'processing', 'published', 'partially_published', 'failed', 'cancelled'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['metadata' => 'array', 'scheduled_at' => 'datetime', 'approved_at' => 'datetime', 'published_at' => 'datetime'];
    }

    public function destinations(): HasMany
    {
        return $this->hasMany(SocialPostDestination::class, 'post_id');
    }

    public function media(): HasMany
    {
        return $this->hasMany(SocialMedia::class, 'post_id')->orderBy('sort_order')->orderBy('id');
    }
}
