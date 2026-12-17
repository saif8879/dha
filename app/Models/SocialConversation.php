<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A direct-message conversation on a social channel (today: Instagram DM). The channel is where the talk happens;
 * how the person first became a lead is kept on the lead (source), not here.
 */
class SocialConversation extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'ai_enabled' => 'boolean', 'tags' => 'array',
            'last_message_at' => 'datetime', 'last_inbound_at' => 'datetime', 'human_takeover_at' => 'datetime',
        ];
    }

    public function connection(): BelongsTo
    {
        return $this->belongsTo(SocialConnection::class, 'connection_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(SocialMessage::class, 'conversation_id');
    }

    public function notes(): HasMany
    {
        return $this->hasMany(SocialConversationNote::class, 'conversation_id');
    }

    /** Meta lets a business answer for 24 hours after the person's last message. */
    public function canReply(): bool
    {
        return $this->last_inbound_at !== null && $this->last_inbound_at->gt(now()->subHours((int) config('instagram.messaging_window_hours', 24)));
    }
}
