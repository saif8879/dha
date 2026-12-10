<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerService extends Model
{
    use HasFactory;

    protected $table = 'customer_services';

    public $timestamps = true;

    protected $fillable = [
        'business_id',
        'branch_id',
        'customer_id',
        'lead_id',
        'service_name',
        'service_reference',
        'amount_minor',
        'currency',
        'started_at',
        'completed_at',
        'status',
        'assigned_employee_id',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'branch_id' => 'integer',
            'customer_id' => 'integer',
            'lead_id' => 'integer',
            'amount_minor' => 'integer',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'assigned_employee_id' => 'integer',
            'metadata' => 'array',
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

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }

    public function assignedEmployee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_employee_id');
    }
}
