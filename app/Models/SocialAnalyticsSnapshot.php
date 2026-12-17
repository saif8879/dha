<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Numbers exactly as Meta returned them. A metric Meta did not return is absent, never zero. */
class SocialAnalyticsSnapshot extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['metrics' => 'array', 'captured_on' => 'date', 'captured_at' => 'datetime'];
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(SocialPostDestination::class, 'destination_id');
    }
}
