<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    use HasFactory;

    protected $table = 'coupons';

    public $timestamps = false;

    protected $fillable = [
        'code',
        'name',
        'discount_type',
        'discount_value',
        'max_discount_minor',
        'usage_limit',
        'usage_count',
        'per_business_limit',
        'minimum_order_minor',
        'starts_at',
        'expires_at',
        'is_active',
        'config',
    ];

    protected function casts(): array
    {
        return [
            'discount_value' => 'integer',
            'config' => 'array',
        ];
    }
}
