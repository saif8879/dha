<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadAssignmentRule extends Model
{
    use HasFactory;

    protected $table = 'lead_assignment_rules';

    public $timestamps = true;

    protected $fillable = [
        'business_id',
        'branch_id',
        'name',
        'mode',
        'priority',
        'conditions',
        'availability_weight',
        'performance_weight',
        'conversion_weight',
        'workload_weight',
        'rating_weight',
        'max_active_leads',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'branch_id' => 'integer',
            'priority' => 'integer',
            'conditions' => 'array',
            'availability_weight' => 'decimal:3',
            'performance_weight' => 'decimal:3',
            'conversion_weight' => 'decimal:3',
            'workload_weight' => 'decimal:3',
            'rating_weight' => 'decimal:3',
            'max_active_leads' => 'integer',
            'is_active' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class, 'branch_id');
    }
}
