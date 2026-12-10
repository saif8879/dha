<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeePerformanceDaily extends Model
{
    use HasFactory;

    protected $table = 'employee_performance_daily';

    public $timestamps = true;

    protected $fillable = [
        'business_id',
        'branch_id',
        'user_id',
        'performance_date',
        'leads_assigned',
        'leads_contacted',
        'leads_converted',
        'leads_lost',
        'response_time_seconds',
        'followups_completed',
        'customer_rating',
        'performance_score',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'branch_id' => 'integer',
            'user_id' => 'integer',
            'performance_date' => 'date',
            'leads_assigned' => 'integer',
            'leads_contacted' => 'integer',
            'leads_converted' => 'integer',
            'leads_lost' => 'integer',
            'response_time_seconds' => 'integer',
            'followups_completed' => 'integer',
            'customer_rating' => 'decimal:2',
            'performance_score' => 'decimal:4',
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

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
