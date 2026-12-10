<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CouponUse extends Model
{
    use HasFactory;

    protected $table = 'coupon_uses';

    public $timestamps = false;

    protected $fillable = [
        'coupon_id',
        'business_id',
        'order_id',
        'discount_minor',
        'used_at',
    ];

    protected function casts(): array
    {
        return [
            'coupon_id' => 'integer',
            'business_id' => 'integer',
            'order_id' => 'integer',
            'discount_minor' => 'integer',
        ];
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class, 'coupon_id');
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }
}
