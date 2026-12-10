<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeAvailability extends Model
{
    use HasFactory;

    protected $table = 'employee_availability';

    public $timestamps = true;

    protected $fillable = [
        'business_id',
        'branch_id',
        'user_id',
        'status',
        'available_from',
        'available_until',
        'reason',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'branch_id' => 'integer',
            'user_id' => 'integer',
            'available_from' => 'datetime',
            'available_until' => 'datetime',
            'updated_by' => 'integer',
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

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
