<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReengagementScore extends Model
{
    use HasFactory;

    protected $table = 'reengagement_scores';

    public $timestamps = false;

    protected $fillable = [
        'business_id',
        'customer_id',
        'score',
        'segment',
        'calculation_factors',
        'calculated_at',
        'expires_at',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'customer_id' => 'integer',
            'score' => 'decimal:4',
            'calculation_factors' => 'array',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }
}
