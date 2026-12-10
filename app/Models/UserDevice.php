<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserDevice extends Model
{
    use HasFactory;

    protected $table = 'user_devices';

    public $timestamps = true;

    protected $fillable = [
        'user_id',
        'device_uuid',
        'fcm_token',
        'platform',
        'app_version',
        'notification_enabled',
        'last_seen_at',
    ];

    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'notification_enabled' => 'boolean',
            'last_seen_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
