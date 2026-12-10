<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class YouTubePost extends Model
{
    protected $table = 'youtube_posts';

    protected $guarded = ['id'];

    protected $hidden = ['upload_session'];

    protected function casts(): array
    {
        return ['upload_session' => 'encrypted', 'publish_at' => 'datetime', 'made_for_kids' => 'boolean'];
    }
}
