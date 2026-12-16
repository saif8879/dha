<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditReservation extends Model
{
    use HasFactory;

    protected $table = 'credit_reservations';

    public $timestamps = false;

    protected $fillable = [
        'public_id',
        'business_id',
        'wallet_id',
        'credits',
        'purpose',
        'reference_type',
        'reference_id',
        'idempotency_key',
        'status',
        'reserved_at',
        'expires_at',
        'consumed_at',
        'released_at',
        'units',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'wallet_id' => 'integer',
            'credits' => 'integer',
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
}
