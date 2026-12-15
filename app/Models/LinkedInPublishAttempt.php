<?php

namespace App\Models;

use App\Models\Concerns\SavesDatesInAppTimezone;
use Illuminate\Database\Eloquent\Model;

class LinkedInPublishAttempt extends Model
{
    use SavesDatesInAppTimezone;

    protected $table = 'linkedin_publish_attempts';

    protected $guarded = ['id'];

    protected $hidden = ['id', 'post_id'];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'finished_at' => 'datetime'];
    }
}
