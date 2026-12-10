<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class YouTubeConnection extends Model
{
    protected $table = 'youtube_connections';

    protected $guarded = ['id'];

    protected $hidden = ['access_token', 'refresh_token'];

    protected function casts(): array
    {
        return ['access_token' => 'encrypted', 'refresh_token' => 'encrypted', 'expires_at' => 'datetime'];
    }
}
