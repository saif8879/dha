<?php

namespace App\Models;

use App\Services\Crm\LeadNotificationService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Lead extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'leads';

    protected static function booted(): void
    {
        static::created(fn (self $lead) => app(LeadNotificationService::class)->changed($lead->id));
        static::updated(fn (self $lead) => app(LeadNotificationService::class)->changed($lead->id, $lead->getRawOriginal()));
    }

    public $timestamps = true;

    protected $fillable = [
        'public_id',
        'business_id',
        'branch_id',
        'pipeline_id',
        'stage_id',
        'status_id',
        'source_id',
        'customer_id',
        'assigned_to',
        'created_by',
        'campaign_id',
        'external_source',
        'external_lead_id',
        'first_name',
        'last_name',
        'email',
        'mobile_country_code',
        'mobile',
        'company_name',
        'requirement',
        'budget_min_minor',
        'budget_max_minor',
        'currency',
        'location_text',
        'expected_purchase_at',
        'priority',
        'ai_temperature',
        'ai_score',
        'manual_score',
        'final_score',
        'last_activity_at',
        'next_followup_at',
        'converted_at',
        'lost_at',
        'lost_reason_id',
        'metadata',
        'instagram_username',
        'threads_username',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'branch_id' => 'integer',
            'pipeline_id' => 'integer',
            'stage_id' => 'integer',
            'status_id' => 'integer',
            'source_id' => 'integer',
            'customer_id' => 'integer',
            'assigned_to' => 'integer',
            'created_by' => 'integer',
            'campaign_id' => 'integer',
            'budget_min_minor' => 'integer',
            'budget_max_minor' => 'integer',
            'expected_purchase_at' => 'date',
            'ai_score' => 'decimal:4',
            'manual_score' => 'decimal:4',
            'final_score' => 'decimal:4',
            'last_activity_at' => 'datetime',
            'next_followup_at' => 'datetime',
            'converted_at' => 'datetime',
            'lost_at' => 'datetime',
            'lost_reason_id' => 'integer',
            'metadata' => 'array',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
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

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function pipeline(): BelongsTo
    {
        return $this->belongsTo(LeadPipeline::class, 'pipeline_id');
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(LeadPipelineStage::class, 'stage_id');
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(LeadStatus::class, 'status_id');
    }

    public function source(): BelongsTo
    {
        return $this->belongsTo(LeadSource::class, 'source_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function assignedTo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(AdCampaign::class, 'campaign_id');
    }

    public function lostReason(): BelongsTo
    {
        return $this->belongsTo(LeadLostReason::class, 'lost_reason_id');
    }

    public function activities(): HasMany
    {
        return $this->hasMany(LeadActivity::class);
    }

    public function remarks(): HasMany
    {
        return $this->hasMany(LeadRemark::class);
    }

    public function followups(): HasMany
    {
        return $this->hasMany(LeadFollowup::class);
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(LeadAssignment::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(LeadTag::class, 'lead_tag');
    }
}
