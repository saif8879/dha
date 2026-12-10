<?php

namespace App\Services\Billing;

use App\Exceptions\InsufficientCreditsException;
use App\Models\CreditWallet;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreditLedgerService
{
    public function assertAvailable(int $businessId, int $credits): void
    {
        $wallet = CreditWallet::where('business_id', $businessId)->first(['balance', 'reserved_balance']);
        $balance = max(0, (int) ($wallet?->balance ?? 0) - (int) ($wallet?->reserved_balance ?? 0));
        if ($credits > $balance) {
            throw new InsufficientCreditsException($balance, $credits);
        }
    }

    public function debit(int $businessId, ?int $branchId, int $userId, int $credits, string $type, string $referenceType, string $referenceId, string $description, array $metadata = []): int
    {
        if ($credits < 1) {
            throw new \InvalidArgumentException('Credit debit must be positive.');
        }
        $wallet = CreditWallet::lockForUpdate()->firstOrCreate(
            ['business_id' => $businessId],
            ['balance' => 0, 'reserved_balance' => 0, 'lifetime_purchased' => 0, 'lifetime_consumed' => 0, 'version' => 1]
        );
        $before = max(0, (int) $wallet->balance);
        $available = max(0, $before - (int) $wallet->reserved_balance);
        if ($credits > $available) {
            throw new InsufficientCreditsException($available, $credits);
        }
        $after = $before - $credits;
        $wallet->update(['balance' => $after, 'lifetime_consumed' => (int) $wallet->lifetime_consumed + $credits, 'last_transaction_at' => now(), 'version' => (int) $wallet->version + 1]);

        return DB::table('credit_transactions')->insertGetId([
            'public_id' => (string) Str::ulid(), 'business_id' => $businessId, 'wallet_id' => $wallet->id,
            'transaction_type' => $type, 'direction' => 'debit', 'credits' => $credits,
            'balance_before' => $before, 'balance_after' => $after, 'reference_type' => $referenceType,
            'reference_id' => $referenceId, 'idempotency_key' => $type.'-'.$referenceId,
            'description' => $description, 'created_by' => $userId,
            'metadata' => json_encode(array_merge($metadata, ['branch_id' => $branchId])), 'created_at' => now(),
        ]);
    }
}
