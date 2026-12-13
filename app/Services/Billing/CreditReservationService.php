<?php

namespace App\Services\Billing;

use App\Exceptions\InsufficientCreditsException;
use App\Models\CreditReservation;
use App\Models\CreditWallet;
use App\Services\Notifications\MemberNotifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreditReservationService
{
    public function reserve(int $businessId, int $credits, string $purpose, string $referenceType, string $referenceId, string $key): CreditReservation
    {
        return DB::transaction(function () use ($businessId, $credits, $purpose, $referenceType, $referenceId, $key) {
            // A repeated key only matches a reservation of the SAME business (never another business's).
            if ($r = CreditReservation::where('idempotency_key', $key)->where('business_id', $businessId)->first()) {
                return $r;
            }
            $w = CreditWallet::where('business_id', $businessId)->lockForUpdate()->firstOrCreate(['business_id' => $businessId], ['balance' => 0, 'reserved_balance' => 0, 'lifetime_purchased' => 0, 'lifetime_consumed' => 0, 'version' => 1]);
            $available = max(0, (int) $w->balance - (int) $w->reserved_balance);
            if ($credits > $available) {
                throw new InsufficientCreditsException($available, $credits);
            }
            $w->update(['reserved_balance' => (int) $w->reserved_balance + $credits, 'version' => (int) $w->version + 1]);

            return CreditReservation::create(['public_id' => (string) Str::ulid(), 'business_id' => $businessId, 'wallet_id' => $w->id, 'credits' => $credits, 'purpose' => $purpose, 'reference_type' => $referenceType, 'reference_id' => $referenceId, 'idempotency_key' => $key, 'status' => 'reserved', 'reserved_at' => now(), 'expires_at' => now()->addDays(370)]);
        });
    }

    public function consume(int $reservationId, int $credits, ?int $branchId, int $userId, string $type, string $referenceType, string $referenceId, string $description, array $metadata = []): int
    {
        return DB::transaction(function () use ($reservationId, $credits, $branchId, $userId, $type, $referenceType, $referenceId, $description, $metadata) {
            $r = CreditReservation::lockForUpdate()->findOrFail($reservationId);
            if ($r->status === 'consumed') {
                return (int) DB::table('credit_transactions')->where('idempotency_key', $type.'-'.$referenceId)->value('id');
            }
            if ($r->status !== 'reserved') {
                throw new \RuntimeException('Credit reservation is no longer active.');
            }
            $w = CreditWallet::whereKey($r->wallet_id)->lockForUpdate()->firstOrFail();
            $remaining = max(0, (int) $w->reserved_balance - (int) $r->credits);
            $available = max(0, (int) $w->balance - $remaining);
            if ($credits > $available) {
                throw new InsufficientCreditsException($available, $credits);
            }$before = (int) $w->balance;
            $after = $before - $credits;
            $w->update(['balance' => $after, 'reserved_balance' => $remaining, 'lifetime_consumed' => (int) $w->lifetime_consumed + $credits, 'last_transaction_at' => now(), 'version' => (int) $w->version + 1]);
            $id = DB::table('credit_transactions')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $r->business_id, 'wallet_id' => $w->id, 'transaction_type' => $type, 'direction' => 'debit', 'credits' => $credits, 'balance_before' => $before, 'balance_after' => $after, 'reference_type' => $referenceType, 'reference_id' => $referenceId, 'idempotency_key' => $type.'-'.$referenceId, 'description' => $description, 'created_by' => $userId, 'metadata' => json_encode(array_merge($metadata, ['branch_id' => $branchId, 'reservation_id' => $r->public_id])), 'created_at' => now()]);
            $r->update(['status' => 'consumed', 'consumed_at' => now()]);
            DB::afterCommit(fn () => rescue(fn () => MemberNotifier::creditsUsed((int) $r->business_id, $before, $after)));

            return $id;
        });
    }

    public function release(?int $id): void
    {
        if (! $id) {
            return;
        }DB::transaction(function () use ($id) {
            $r = CreditReservation::lockForUpdate()->find($id);
            if (! $r || $r->status !== 'reserved') {
                return;
            }$w = CreditWallet::whereKey($r->wallet_id)->lockForUpdate()->first();
            if ($w) {
                $w->update(['reserved_balance' => max(0, (int) $w->reserved_balance - (int) $r->credits), 'version' => (int) $w->version + 1]);
            }$r->update(['status' => 'released', 'released_at' => now()]);
        });
    }
}
