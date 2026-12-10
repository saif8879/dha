<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebsiteScrapeJob extends Model
{
    use HasFactory;

    protected $table = 'website_scrape_jobs';

    public $timestamps = true;

    protected $fillable = [
        'public_id',
        'business_id',
        'requested_by',
        'url',
        'status',
        'provider',
        'started_at',
        'completed_at',
        'failed_at',
        'error_message',
        'raw_response',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'requested_by' => 'integer',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'failed_at' => 'datetime',
            'raw_response' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function requestedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'requested_by');
    }
}
