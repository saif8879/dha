<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AdLeadForm extends Model
{
    use HasFactory;

    protected $table = 'ad_lead_forms';

    public $timestamps = false;

    protected $fillable = [
        'business_id',
        'social_account_id',
        'provider_form_id',
        'name',
        'field_mapping',
        'branch_id',
        'pipeline_id',
        'assignment_rule_id',
        'status',
        'last_synced_at',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'social_account_id' => 'integer',
            'field_mapping' => 'array',
            'branch_id' => 'integer',
            'pipeline_id' => 'integer',
            'assignment_rule_id' => 'integer',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function socialAccount(): BelongsTo
    {
        return $this->belongsTo(SocialAccount::class, 'social_account_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }

    public function pipeline(): BelongsTo
    {
        return $this->belongsTo(LeadPipeline::class, 'pipeline_id');
    }
}
