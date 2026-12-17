<?php

namespace App\Services\Billing;

use App\Exceptions\InsufficientCreditsException;
use App\Models\CreditReservation;
use App\Services\Notifications\CreditAlerts;
use App\Services\Notifications\MemberNotifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * The account wallet of the Monthly Bundle, counted in wallet units (1 unit = 0.01 credit).
 *
 * - Included credits come with the package, once per account and cycle, and expire when the cycle ends.
 * - Purchased credits (top-ups, old packs, credits added by Dhanode) carry forward.
 * - Usage takes included credits first. Each event is stored once, with its quantity, rate, cycle and both
 *   balance changes, in one transaction. Repeating a saved event returns the saved result.
 */
final class BundleWallet
{
    /** @return array{included: int, purchased: int, reserved: int, available: int, allowance: int, used_percent: int, cycle_key: string|null, account: BillingAccount} */
    public function balance(int $businessId): array
    {
        return DB::transaction(function () use ($businessId): array {
            [$account, $wallet] = $this->lock($businessId);

            return $this->describe($wallet) + ['account' => $account];
        });
    }

    public function available(int $businessId): int
    {
        return $this->balance($businessId)['available'];
    }

    public function assertAvailable(int $businessId, int $units): void
    {
        $available = $this->available($businessId);
        if ($units > $available) {
            throw InsufficientCreditsException::units($available, $units);
        }
    }

    /**
     * Takes credits for usage. $event: key, type, description, reference_type, reference_id, user_id, branch_id,
     * quantity, rate_units, metadata, business_id (where it happened, defaults to $businessId).
     */
    public function spend(int $businessId, int $units, array $event): object
    {
        if ($units < 1) {
            throw new \InvalidArgumentException('A wallet charge must be at least 0.01 credit.');
        }

        return DB::transaction(function () use ($businessId, $units, $event): object {
            [$account, $wallet] = $this->lock($businessId);
            if ($done = $this->saved($event['key'], (int) $wallet->id)) {
                return $done;
            }
            $available = (int) $wallet->included_units + (int) $wallet->purchased_units - (int) $wallet->reserved_units;
            if ($units > $available) {
                throw InsufficientCreditsException::units(max(0, $available), $units);
            }
            $fromIncluded = min($units, (int) $wallet->included_units);
            $row = $this->write($wallet, ['included_units' => -$fromIncluded, 'purchased_units' => -($units - $fromIncluded)], 'debit', $units, $event + ['business_id' => $businessId], $account);
            $this->afterUsage($account, $row);

            return $row;
        });
    }

    /** Adds purchased credits: a top-up, credits added by Dhanode, or a refund of usage. They carry forward. */
    public function add(int $businessId, int $units, array $event): object
    {
        if ($units < 1) {
            throw new \InvalidArgumentException('Credits added must be at least 0.01 credit.');
        }

        return DB::transaction(function () use ($businessId, $units, $event): object {
            [$account, $wallet] = $this->lock($businessId);
            if ($done = $this->saved($event['key'], (int) $wallet->id)) {
                return $done;
            }

            return $this->write($wallet, ['purchased_units' => $units], 'credit', $units, $event + ['business_id' => $businessId], $account);
        });
    }

    /** Removes credits by hand (a correction by Dhanode): bought credits first, then included credits. */
    public function remove(int $businessId, int $units, array $event): object
    {
        if ($units < 1) {
            throw new \InvalidArgumentException('Credits removed must be at least 0.01 credit.');
        }

        return DB::transaction(function () use ($businessId, $units, $event): object {
            [$account, $wallet] = $this->lock($businessId);
            if ($done = $this->saved($event['key'], (int) $wallet->id)) {
                return $done;
            }
            $available = (int) $wallet->included_units + (int) $wallet->purchased_units - (int) $wallet->reserved_units;
            if ($units > $available) {
                throw InsufficientCreditsException::units(max(0, $available), $units);
            }
            $fromPurchased = min($units, max(0, (int) $wallet->purchased_units));

            return $this->write($wallet, ['purchased_units' => -$fromPurchased, 'included_units' => -($units - $fromPurchased)], 'debit', $units, $event + ['business_id' => $businessId], $account);
        });
    }

    /** Holds credits for a job that is charged later. Repeating the key returns the same hold. */
    public function reserve(int $businessId, int $units, string $purpose, string $referenceType, string $referenceId, string $key): CreditReservation
    {
        return DB::transaction(function () use ($businessId, $units, $purpose, $referenceType, $referenceId, $key): CreditReservation {
            if ($held = CreditReservation::where('idempotency_key', $key)->where('business_id', $businessId)->first()) {
                return $held;
            }
            [, $wallet] = $this->lock($businessId);
            $available = (int) $wallet->included_units + (int) $wallet->purchased_units - (int) $wallet->reserved_units;
            if ($units > $available) {
                throw InsufficientCreditsException::units(max(0, $available), $units);
            }
            $this->save($wallet, ['reserved_units' => (int) $wallet->reserved_units + $units]);
            CreditAlerts::track((int) $wallet->id);

            return CreditReservation::create(['public_id' => (string) Str::ulid(), 'business_id' => $businessId, 'wallet_id' => $wallet->id, 'credits' => intdiv($units + 99, 100), 'units' => $units,
                'purpose' => $purpose, 'reference_type' => $referenceType, 'reference_id' => $referenceId, 'idempotency_key' => $key, 'status' => 'reserved', 'reserved_at' => now(), 'expires_at' => now()->addDays(370)]);
        });
    }

    /** Charges a held job. The hold is released and the real amount taken, included credits first. */
    public function consume(int $reservationId, int $units, array $event): object
    {
        return DB::transaction(function () use ($reservationId, $units, $event): object {
            $reservation = DB::table('credit_reservations')->where('id', $reservationId)->lockForUpdate()->first();
            if ($reservation === null) {
                throw new \RuntimeException('Credit reservation was not found.');
            }
            if ($reservation->status === 'consumed' && ($done = $this->saved($event['key'], (int) $reservation->wallet_id))) {
                return $done;
            }
            if ($reservation->status !== 'reserved') {
                throw new \RuntimeException('Credit reservation is no longer active.');
            }
            $held = (int) ($reservation->units ?? ((int) $reservation->credits * 100));
            [$account, $wallet] = $this->lockWallet((int) $reservation->wallet_id, (int) $reservation->business_id);
            $otherHolds = max(0, (int) $wallet->reserved_units - $held);
            $available = (int) $wallet->included_units + (int) $wallet->purchased_units - $otherHolds;
            if ($units > $available) {
                throw InsufficientCreditsException::units(max(0, $available), $units);
            }
            $fromIncluded = min($units, (int) $wallet->included_units);
            $row = $this->write($wallet, ['included_units' => -$fromIncluded, 'purchased_units' => -($units - $fromIncluded), 'reserved_units' => -$held],
                'debit', $units, $event + ['business_id' => (int) $reservation->business_id, 'metadata' => ($event['metadata'] ?? []) + ['reservation_id' => $reservation->public_id]], $account);
            DB::table('credit_reservations')->where('id', $reservation->id)->update(['status' => 'consumed', 'consumed_at' => now(), 'updated_at' => now()]);
            if ($account) {
                $this->afterUsage($account, $row);
            }

            return $row;
        });
    }

    public function release(?int $reservationId): void
    {
        if (! $reservationId) {
            return;
        }
        DB::transaction(function () use ($reservationId): void {
            $reservation = DB::table('credit_reservations')->where('id', $reservationId)->lockForUpdate()->first();
            if (! $reservation || $reservation->status !== 'reserved') {
                return;
            }
            $wallet = DB::table('credit_wallets')->where('id', $reservation->wallet_id)->lockForUpdate()->first();
            if ($wallet) {
                $held = (int) ($reservation->units ?? ((int) $reservation->credits * 100));
                $this->save($wallet, ['reserved_units' => max(0, (int) $wallet->reserved_units - $held)]);
                CreditAlerts::track((int) $wallet->id);
            }
            DB::table('credit_reservations')->where('id', $reservation->id)->update(['status' => 'released', 'released_at' => now(), 'updated_at' => now()]);
        });
    }

    /** Brings the included credits up to date without any usage: used by the hourly cycle job and the wallet pages. */
    public function refresh(int $businessId): void
    {
        DB::transaction(fn () => $this->lock($businessId));
    }

    /**
     * Locks the account wallet and starts a new cycle when needed: unused included credits expire and the new
     * allowance is granted once per account and cycle.
     *
     * @return array{0: BillingAccount, 1: object}
     */
    private function lock(int $businessId): array
    {
        app(BillingCycles::class)->rollIfDue($businessId);
        $account = BillingAccount::forBusiness($businessId);
        DB::table('businesses')->where('id', $account->mainBusinessId)->lockForUpdate()->first(['id']);
        $wallet = DB::table('credit_wallets')->where('business_id', $account->mainBusinessId)->lockForUpdate()->first();
        if (! $wallet) {
            DB::table('credit_wallets')->insert(['business_id' => $account->mainBusinessId, 'balance' => 0, 'reserved_balance' => 0, 'lifetime_purchased' => 0, 'lifetime_consumed' => 0, 'version' => 1, 'created_at' => now(), 'updated_at' => now()]);
            $wallet = DB::table('credit_wallets')->where('business_id', $account->mainBusinessId)->lockForUpdate()->first();
        }

        return [$account, $this->sync($account, $this->adoptLegacy($wallet))];
    }

    /** @return array{0: BillingAccount|null, 1: object} A reservation's wallet; included credits are synced only on the account wallet. */
    private function lockWallet(int $walletId, int $businessId): array
    {
        $account = BillingAccount::forBusiness($businessId);
        $wallet = $this->adoptLegacy(DB::table('credit_wallets')->where('id', $walletId)->lockForUpdate()->first());
        if ((int) $wallet->business_id !== $account->mainBusinessId) {
            return [null, $wallet];
        }

        return [$account, $this->sync($account, $wallet)];
    }

    /**
     * A wallet written only in whole credits (by code from before the Monthly Bundle) gets the same number as bought
     * credits, like the migration did. Only when every unit column is empty, so a reset to 0 never removes credits.
     */
    private function adoptLegacy(object $wallet): object
    {
        $values = [];
        if ((int) $wallet->included_units === 0 && (int) $wallet->purchased_units === 0 && (int) $wallet->balance > 0) {
            $values['purchased_units'] = (int) $wallet->balance * 100;
        }
        if ((int) $wallet->reserved_units === 0 && (int) $wallet->reserved_balance > 0) {
            $values['reserved_units'] = (int) $wallet->reserved_balance * 100;
        }
        if ($values) {
            DB::table('credit_wallets')->where('id', $wallet->id)->update($values);
            foreach ($values as $column => $value) {
                $wallet->{$column} = $value;
            }
        }

        return $wallet;
    }

    private function sync(BillingAccount $account, object $wallet): object
    {
        $key = $account->cycleKey();
        if ($wallet->cycle_key === $key) {
            return $wallet;
        }
        $event = ['business_id' => $account->mainBusinessId, 'reference_type' => 'subscription', 'reference_id' => (string) ($account->subscription->public_id ?? '')];
        if ((int) $wallet->included_units > 0) {
            $wallet = $this->write($wallet, ['included_units' => -(int) $wallet->included_units], 'debit', (int) $wallet->included_units, $event + [
                'key' => 'allowance-expired:'.$wallet->id.':'.$wallet->cycle_key, 'type' => 'allowance_expired',
                'description' => 'Unused included credits expired at the end of the cycle', 'cycle_key' => $wallet->cycle_key,
            ], $account, false);
        }
        $this->save($wallet, ['cycle_key' => $key, 'allowance_units' => 0, 'alerted_percent' => 0]);
        $wallet = DB::table('credit_wallets')->where('id', $wallet->id)->first();
        if ($key === null) {
            return $wallet;
        }
        $units = $account->allowanceUnits();
        $grantKey = $account->onTrial() ? 'trial-credits:'.$account->ownerId : 'allowance:'.$account->ownerId.':'.$key;
        if ($units < 1 || $this->saved($grantKey)) {
            return $wallet;
        }
        $wallet = $this->write($wallet, ['included_units' => $units], 'credit', $units, $event + [
            'key' => $grantKey, 'type' => $account->onTrial() ? 'trial_credits' : 'allowance_granted', 'cycle_key' => $key,
            'description' => $account->onTrial() ? 'Free trial credits' : $account->packageName().' monthly credits',
        ], $account, false);
        $this->save($wallet, ['allowance_units' => $units]);

        return DB::table('credit_wallets')->where('id', $wallet->id)->first();
    }

    /**
     * Saves the new balances and the event together. Returns the event row, or the updated wallet when $returnEvent is false.
     *
     * @param array<string, int> $changes
     */
    private function write(object $wallet, array $changes, string $direction, int $units, array $event, ?BillingAccount $account, bool $returnEvent = true): object
    {
        $included = (int) $wallet->included_units + ($changes['included_units'] ?? 0);
        $purchased = (int) $wallet->purchased_units + ($changes['purchased_units'] ?? 0);
        $reserved = (int) $wallet->reserved_units + ($changes['reserved_units'] ?? 0);
        if ($included < 0 || $purchased < 0 || $reserved < 0) {
            throw new \LogicException('A wallet balance cannot go below zero.');
        }
        $before = intdiv((int) $wallet->included_units + (int) $wallet->purchased_units, 100);
        $after = intdiv($included + $purchased, 100);
        $values = ['included_units' => $included, 'purchased_units' => $purchased, 'reserved_units' => $reserved];
        if ($direction === 'debit' && ($event['type'] ?? '') !== 'allowance_expired') {
            $values['lifetime_consumed'] = (int) $wallet->lifetime_consumed + intdiv($units + 50, 100);
        }
        if ($direction === 'credit' && ($changes['purchased_units'] ?? 0) > 0) {
            $values['lifetime_purchased'] = (int) $wallet->lifetime_purchased + intdiv($units + 50, 100);
        }
        $this->save($wallet, $values);
        $id = DB::table('credit_transactions')->insertGetId([
            'public_id' => (string) Str::ulid(), 'business_id' => (int) ($event['business_id'] ?? $wallet->business_id), 'wallet_id' => $wallet->id,
            'transaction_type' => $event['type'], 'direction' => $direction, 'credits' => intdiv($units, 100), 'balance_before' => $before, 'balance_after' => $after,
            'reference_type' => $event['reference_type'] ?? null, 'reference_id' => isset($event['reference_id']) ? (string) $event['reference_id'] : null,
            'idempotency_key' => $event['key'], 'description' => Str::limit((string) ($event['description'] ?? ''), 250, ''), 'expires_at' => null,
            'created_by' => $event['user_id'] ?? null, 'metadata' => json_encode(($event['metadata'] ?? []) + array_filter(['branch_id' => $event['branch_id'] ?? null])),
            'created_at' => now(), 'units' => $units, 'included_change' => $changes['included_units'] ?? 0, 'purchased_change' => $changes['purchased_units'] ?? 0,
            'included_after' => $included, 'purchased_after' => $purchased, 'cycle_key' => $event['cycle_key'] ?? $account?->cycleKey(),
            'quantity' => $event['quantity'] ?? null, 'rate_units' => $event['rate_units'] ?? null,
        ]);
        // Low credit / top-up needed alerts: sent once when the balance falls past a level, reset by new credits.
        CreditAlerts::track((int) $wallet->id);

        return $returnEvent ? DB::table('credit_transactions')->where('id', $id)->first() : DB::table('credit_wallets')->where('id', $wallet->id)->first();
    }

    /** @param array<string, mixed> $values */
    private function save(object $wallet, array $values): void
    {
        $included = (int) ($values['included_units'] ?? $wallet->included_units);
        $purchased = (int) ($values['purchased_units'] ?? $wallet->purchased_units);
        $reserved = (int) ($values['reserved_units'] ?? $wallet->reserved_units);
        // Whole credits for the older pages and the app, which read these two columns.
        $values += ['balance' => intdiv($included + $purchased, 100), 'reserved_balance' => intdiv($reserved + 99, 100)];
        DB::table('credit_wallets')->where('id', $wallet->id)->update($values + ['version' => (int) $wallet->version + 1, 'last_transaction_at' => now(), 'updated_at' => now()]);
        foreach ($values as $column => $value) {
            $wallet->{$column} = $value;
        }
        $wallet->version = (int) $wallet->version + 1;
    }

    /** A saved event with this key. The same key from another account is refused, never returned. */
    private function saved(string $key, ?int $walletId = null): ?object
    {
        $row = DB::table('credit_transactions')->where('idempotency_key', $key)->first();
        abort_if($row && $walletId !== null && (int) $row->wallet_id !== $walletId, 409, 'This event ID belongs to another account.');

        return $row;
    }

    /** @return array{included: int, purchased: int, reserved: int, available: int, allowance: int, used_percent: int, cycle_key: string|null} */
    private function describe(object $wallet): array
    {
        $included = (int) $wallet->included_units;
        $allowance = (int) $wallet->allowance_units;

        return [
            'included' => $included, 'purchased' => (int) $wallet->purchased_units, 'reserved' => (int) $wallet->reserved_units,
            'available' => max(0, $included + (int) $wallet->purchased_units - (int) $wallet->reserved_units), 'allowance' => $allowance,
            'used_percent' => $allowance > 0 ? intdiv(($allowance - $included) * 100, $allowance) : 0, 'cycle_key' => $wallet->cycle_key,
        ];
    }

    /** Tells the owner once per cycle at 80% and at 100% of the included credits. */
    private function afterUsage(BillingAccount $account, object $row): void
    {
        $wallet = DB::table('credit_wallets')->where('id', $row->wallet_id)->first();
        $allowance = (int) $wallet->allowance_units;
        if ($allowance < 1) {
            return;
        }
        $used = intdiv(($allowance - (int) $wallet->included_units) * 100, $allowance);
        $crossed = collect(MonthlyBundle::alertPercents())->filter(fn (int $p) => $used >= $p && (int) $wallet->alerted_percent < $p)->max();
        if (! $crossed) {
            return;
        }
        DB::table('credit_wallets')->where('id', $wallet->id)->update(['alerted_percent' => $crossed]);
        $usedUnits = $allowance - (int) $wallet->included_units;
        DB::afterCommit(fn () => rescue(fn () => MemberNotifier::allowanceUsed($account->mainBusinessId, $crossed, $usedUnits, $allowance, $account->packageName())));
    }
}
