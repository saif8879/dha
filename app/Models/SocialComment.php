<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** An Instagram comment or a Threads reply/mention on the business's content. */
class SocialComment extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_own' => 'boolean', 'hidden' => 'boolean', 'commented_at' => 'datetime', 'replied_at' => 'datetime', 'private_reply_sent_at' => 'datetime'];
    }

    public function connection(): BelongsTo
    {
        return $this->belongsTo(SocialConnection::class, 'connection_id');
    }
}
