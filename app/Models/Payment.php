<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    use HasFactory;

    protected $table = 'payments';

    public $timestamps = false;

    protected $fillable = [
        'public_id',
        'business_id',
        'order_id',
        'provider',
        'provider_payment_id',
        'provider_order_id',
        'amount_minor',
        'currency',
        'method',
        'status',
        'paid_at',
        'failed_at',
        'failure_reason',
        'provider_payload',
    ];

    protected $hidden = [
        'provider_payload',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'order_id' => 'integer',
            'amount_minor' => 'integer',
            'provider_payload' => 'array',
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

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class, 'order_id');
    }
}
