<?php

namespace App\Services\Billing;

use App\Exceptions\InsufficientCreditsException;
use App\Models\CreditWallet;
use App\Services\Notifications\MemberNotifier;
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

        $id = DB::table('credit_transactions')->insertGetId([
            'public_id' => (string) Str::ulid(), 'business_id' => $businessId, 'wallet_id' => $wallet->id,
            'transaction_type' => $type, 'direction' => 'debit', 'credits' => $credits,
            'balance_before' => $before, 'balance_after' => $after, 'reference_type' => $referenceType,
            'reference_id' => $referenceId, 'idempotency_key' => $type.'-'.$referenceId,
            'description' => $description, 'created_by' => $userId,
            'metadata' => json_encode(array_merge($metadata, ['branch_id' => $branchId])), 'created_at' => now(),
        ]);
        DB::afterCommit(fn () => rescue(fn () => MemberNotifier::creditsUsed($businessId, $before, $after)));

        return $id;
    }

    /**
     * Manual change by a platform admin. A positive number adds credits, a negative number removes them.
     * Reserved credits belong to running jobs, so they can never be removed. Repeating the same key changes nothing.
     *
     * @return array{applied: bool, before: int, after: int}
     */
    public function adjust(int $businessId, int $credits, int $adminId, string $reason, string $key): array
    {
        if ($credits === 0) {
            throw new \InvalidArgumentException('Credit adjustment cannot be zero.');
        }

        return DB::transaction(function () use ($businessId, $credits, $adminId, $reason, $key): array {
            DB::table('businesses')->where('id', $businessId)->lockForUpdate()->first();
            $wallet = CreditWallet::lockForUpdate()->firstOrCreate(
                ['business_id' => $businessId],
                ['balance' => 0, 'reserved_balance' => 0, 'lifetime_purchased' => 0, 'lifetime_consumed' => 0, 'version' => 1]
            );
            $idempotencyKey = 'admin-adjust:'.$businessId.':'.$key;
            if ($done = DB::table('credit_transactions')->where('idempotency_key', $idempotencyKey)->first()) {
                return ['applied' => false, 'before' => (int) $done->balance_before, 'after' => (int) $done->balance_after];
            }
            $before = (int) $wallet->balance;
            $available = max(0, $before - (int) $wallet->reserved_balance);
            if ($credits < 0 && abs($credits) > $available) {
                throw new InsufficientCreditsException($available, abs($credits));
            }
            $after = $before + $credits;
            $wallet->update(['balance' => $after, 'last_transaction_at' => now(), 'version' => (int) $wallet->version + 1]);
            DB::table('credit_transactions')->insert([
                'public_id' => (string) Str::ulid(), 'business_id' => $businessId, 'wallet_id' => $wallet->id,
                'transaction_type' => $credits > 0 ? 'admin_grant' : 'admin_deduction', 'direction' => $credits > 0 ? 'credit' : 'debit',
                'credits' => abs($credits), 'balance_before' => $before, 'balance_after' => $after,
                'reference_type' => 'admin_adjustment', 'reference_id' => $key, 'idempotency_key' => $idempotencyKey,
                'description' => Str::limit($credits > 0 ? 'Credits added by Dhanode' : 'Credits corrected by Dhanode', 250, ''),
                'created_by' => $adminId, 'metadata' => json_encode(['reason' => $reason]), 'created_at' => now(),
            ]);

            return ['applied' => true, 'before' => $before, 'after' => $after];
        });
    }
}
