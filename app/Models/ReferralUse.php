<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReferralUse extends Model
{
    use HasFactory;

    protected $table = 'referral_uses';

    public $timestamps = true;

    protected $fillable = [
        'referral_code_id',
        'referred_user_id',
        'reward_status',
        'reward_credit_transaction_id',
        'qualified_at',
    ];

    protected function casts(): array
    {
        return [
            'referral_code_id' => 'integer',
            'referred_user_id' => 'integer',
            'reward_credit_transaction_id' => 'integer',
            'qualified_at' => 'datetime',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function referralCode(): BelongsTo
    {
        return $this->belongsTo(ReferralCode::class, 'referral_code_id');
    }

    public function referredUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'referred_user_id');
    }

    public function rewardCreditTransaction(): BelongsTo
    {
        return $this->belongsTo(CreditTransaction::class, 'reward_credit_transaction_id');
    }
}
