<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmployeeRating extends Model
{
    use HasFactory;

    protected $table = 'employee_ratings';

    public $timestamps = true;

    protected $fillable = [
        'business_id',
        'employee_user_id',
        'rated_by_user_id',
        'customer_id',
        'lead_id',
        'rating',
        'comment',
        'source',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'employee_user_id' => 'integer',
            'rated_by_user_id' => 'integer',
            'customer_id' => 'integer',
            'lead_id' => 'integer',
            'rating' => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function employeeUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'employee_user_id');
    }

    public function ratedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'rated_by_user_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class, 'lead_id');
    }
}
