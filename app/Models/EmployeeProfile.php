<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class EmployeeProfile extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'employee_profiles';

    public $timestamps = true;

    protected $fillable = [
        'business_id',
        'user_id',
        'employee_code',
        'designation',
        'department_id',
        'reporting_manager_id',
        'joining_date',
        'employment_type',
        'max_active_leads',
        'availability_status',
        'skills',
        'performance_score',
        'average_rating',
        'total_assigned_leads',
        'total_converted_leads',
        'is_auto_assignable',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'user_id' => 'integer',
            'department_id' => 'integer',
            'reporting_manager_id' => 'integer',
            'joining_date' => 'date',
            'max_active_leads' => 'integer',
            'skills' => 'array',
            'performance_score' => 'decimal:4',
            'average_rating' => 'decimal:2',
            'total_assigned_leads' => 'integer',
            'total_converted_leads' => 'integer',
            'is_auto_assignable' => 'boolean',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    public function reportingManager(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reporting_manager_id');
    }
}
