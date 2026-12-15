<?php

namespace App\Models;

use App\Models\Concerns\SavesDatesInAppTimezone;
use Illuminate\Database\Eloquent\Model;

class LinkedInMedia extends Model
{
    use SavesDatesInAppTimezone;

    protected $table = 'linkedin_media';

    protected $guarded = ['id'];

    protected $hidden = ['id', 'business_id', 'post_id', 'uploaded_by', 'disk', 'path', 'owner_urn'];

    protected function casts(): array
    {
        return ['owned_file' => 'boolean', 'upload_started_at' => 'datetime'];
    }
}
