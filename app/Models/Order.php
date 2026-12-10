<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Order extends Model
{
    use HasFactory;

    protected $table = 'orders';

    public $timestamps = false;

    protected $fillable = [
        'public_id',
        'business_id',
        'user_id',
        'plan_id',
        'order_number',
        'order_type',
        'subtotal_minor',
        'tax_minor',
        'discount_minor',
        'total_minor',
        'currency',
        'status',
        'coupon_id',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'user_id' => 'integer',
            'plan_id' => 'integer',
            'subtotal_minor' => 'integer',
            'tax_minor' => 'integer',
            'discount_minor' => 'integer',
            'total_minor' => 'integer',
            'coupon_id' => 'integer',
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

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class, 'plan_id');
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class, 'coupon_id');
    }
}
