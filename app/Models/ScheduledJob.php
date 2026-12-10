<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScheduledJob extends Model
{
    use HasFactory;

    protected $table = 'scheduled_jobs';

    public $timestamps = false;

    protected $fillable = [
        'business_id',
        'job_type',
        'reference_type',
        'reference_id',
        'scheduled_at',
        'started_at',
        'completed_at',
        'status',
        'attempts',
        'error_message',
        'payload',
    ];

    protected $hidden = [
        'payload',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'payload' => 'array',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }
}
