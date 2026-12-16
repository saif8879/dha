<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CreditWallet extends Model
{
    use HasFactory;

    protected $table = 'credit_wallets';

    public $timestamps = false;

    protected $fillable = [
        'business_id',
        'balance',
        'reserved_balance',
        'lifetime_purchased',
        'lifetime_consumed',
        'last_transaction_at',
        'version',
        'included_units',
        'purchased_units',
        'reserved_units',
        'allowance_units',
        'cycle_key',
        'alerted_percent',
    ];

    protected function casts(): array
    {
        return [
            'business_id' => 'integer',
            'balance' => 'integer',
            'reserved_balance' => 'integer',
            'lifetime_purchased' => 'integer',
            'lifetime_consumed' => 'integer',
            'version' => 'integer',
        ];
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class, 'business_id');
    }
}
