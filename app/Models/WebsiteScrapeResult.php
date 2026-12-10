<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WebsiteScrapeResult extends Model
{
    use HasFactory;

    protected $table = 'website_scrape_results';

    public $timestamps = true;

    protected $fillable = [
        'scrape_job_id',
        'business_id',
        'page_url',
        'page_type',
        'title',
        'meta_description',
        'content',
        'logo_url',
        'emails',
        'phones',
        'social_links',
        'structured_data',
        'ai_summary',
        'approval_status',
        'approved_by',
        'approved_at',
    ];

    protected function casts(): array
    {
        return [
            'scrape_job_id' => 'integer',
            'business_id' => 'integer',
            'emails' => 'array',
            'phones' => 'array',
            'social_links' => 'array',
            'structured_data' => 'array',
            'approved_by' => 'integer',
            'approved_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function scrapeJob(): BelongsTo
    {
        return $this->belongsTo(WebsiteScrapeJob::class, 'scrape_job_id');
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function approvedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }
}
