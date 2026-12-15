<?php

namespace App\Models;

use App\Models\Concerns\SavesDatesInAppTimezone;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class LinkedInPost extends Model
{
    use SavesDatesInAppTimezone;

    public const EDITABLE = ['draft', 'scheduled', 'in_queue', 'failed', 'cancelled'];

    /** Statuses in which LinkedIn may already hold the post: never sent again automatically. */
    public const LOCKED = ['publishing', 'published', 'verification_required'];

    protected $table = 'linkedin_posts';

    protected $guarded = ['id'];

    protected $hidden = ['id', 'business_id', 'created_by', 'approved_by', 'destination_id', 'schedule_id', 'approved_hash', 'idempotency_key'];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime', 'approved_at' => 'datetime', 'publish_started_at' => 'datetime', 'post_request_sent_at' => 'datetime',
            'published_at' => 'datetime', 'metadata' => 'array', 'utm_tracking' => 'boolean',
        ];
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(LinkedInDestination::class, 'destination_id');
    }

    public function schedule(): BelongsTo
    {
        return $this->belongsTo(LinkedInSchedule::class, 'schedule_id');
    }

    public function media(): HasMany
    {
        return $this->hasMany(LinkedInMedia::class, 'post_id')->orderBy('sort_order')->orderBy('id');
    }

    public function attemptsLog(): HasMany
    {
        return $this->hasMany(LinkedInPublishAttempt::class, 'post_id')->latest('id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /** Fingerprint of what the person approved: text, media, link and destination. A change after approval stops publication. */
    public function contentHash(): string
    {
        $media = $this->media()->get(['path', 'kind', 'alt_text', 'sort_order'])->map(fn ($m) => [$m->path, $m->kind, $m->alt_text, $m->sort_order])->all();

        return hash('sha256', json_encode([$this->commentary, $this->post_type, $this->article_url, $this->article_title, $this->article_description, $this->destination_id, $media], JSON_UNESCAPED_UNICODE));
    }
}
