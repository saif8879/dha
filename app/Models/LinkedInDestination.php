<?php

namespace App\Models;

use App\Models\Concerns\SavesDatesInAppTimezone;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Where a post can go: the member's own profile or a company page the member administers. */
class LinkedInDestination extends Model
{
    use SavesDatesInAppTimezone;

    protected $table = 'linkedin_destinations';

    protected $guarded = ['id'];

    protected $hidden = ['id', 'business_id', 'connection_id'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function connection(): BelongsTo
    {
        return $this->belongsTo(LinkedInConnection::class, 'connection_id');
    }
}
