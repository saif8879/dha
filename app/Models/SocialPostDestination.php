<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** One account and format a post goes to. Each destination succeeds or fails on its own. */
class SocialPostDestination extends Model
{
    public const DONE = ['published', 'failed', 'cancelled', 'verification_required'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'options' => 'array', 'child_container_ids' => 'array', 'metadata' => 'array',
            'container_created_at' => 'datetime', 'publish_requested_at' => 'datetime', 'published_at' => 'datetime', 'next_attempt_at' => 'datetime',
        ];
    }

    public function post(): BelongsTo
    {
        return $this->belongsTo(SocialPost::class, 'post_id');
    }

    public function connection(): BelongsTo
    {
        return $this->belongsTo(SocialConnection::class, 'connection_id');
    }

    public function attemptsLog(): HasMany
    {
        return $this->hasMany(SocialPublishAttempt::class, 'destination_id');
    }
}
