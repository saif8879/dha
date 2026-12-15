<?php

namespace App\Models;

use App\Models\Concerns\SavesDatesInAppTimezone;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A recurring posting slot. Each slot publishes the next approved post in its queue, never new or unapproved content. */
class LinkedInSchedule extends Model
{
    use SavesDatesInAppTimezone;

    protected $table = 'linkedin_schedules';

    protected $guarded = ['id'];

    protected $hidden = ['id', 'business_id', 'created_by', 'destination_id'];

    protected function casts(): array
    {
        return ['weekdays' => 'array', 'next_run_at' => 'datetime', 'last_run_at' => 'datetime', 'empty_warned_at' => 'datetime'];
    }

    public function destination(): BelongsTo
    {
        return $this->belongsTo(LinkedInDestination::class, 'destination_id');
    }
}
