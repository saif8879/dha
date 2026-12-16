<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditTransaction extends Model
{
    use HasFactory;

    protected $table = 'credit_transactions';

    public $timestamps = false;

    protected $fillable = [
        'public_id',
        'business_id',
        'wallet_id',
        'transaction_type',
        'direction',
        'credits',
        'balance_before',
        'balance_after',
        'reference_type',
        'reference_id',
        'idempotency_key',
        'description',
        'expires_at',
        'created_by',
        'metadata',
        'units',
        'included_change',
        'purchased_change',
        'included_after',
        'purchased_after',
        'cycle_key',
        'quantity',
        'rate_units',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'wallet_id' => 'integer',
            'credits' => 'integer',
            'balance_before' => 'integer',
            'balance_after' => 'integer',
            'created_by' => 'integer',
            'metadata' => 'array',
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

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
