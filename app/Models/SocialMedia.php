<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A photo or video of a social post. Meta fetches it through a short-lived signed link (social.media.public). */
class SocialMedia extends Model
{
    protected $table = 'social_media';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['duration_seconds' => 'float'];
    }
}
