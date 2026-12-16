<?php

namespace App\Services\Billing;

use App\Services\Notifications\MemberNotifier;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Whole-credit entry points kept for the image, video, prompt and LinkedIn features. They all go through the
 * account wallet (BundleWallet), so included credits are used first and every charge is stored once.
 */
class CreditLedgerService
{
    public function __construct(private readonly BundleWallet $wallet) {}

    public function assertAvailable(int $businessId, int $credits): void
    {
        $this->wallet->assertAvailable($businessId, $credits * MonthlyBundle::UNITS_PER_CREDIT);
    }

    /** Charges whole credits. Repeating the same type and reference returns the first charge. */
    public function debit(int $businessId, ?int $branchId, int $userId, int $credits, string $type, string $referenceType, string $referenceId, string $description, array $metadata = []): int
    {
        if ($credits < 1) {
            throw new \InvalidArgumentException('Credit debit must be positive.');
        }

        return $this->debitUnits($businessId, $branchId, $userId, $credits * MonthlyBundle::UNITS_PER_CREDIT, $type, $referenceType, $referenceId, $description, $metadata);
    }

    /** Charges exact wallet units, for example 25 units (0.25 credit) for one AI reply. */
    public function debitUnits(int $businessId, ?int $branchId, ?int $userId, int $units, string $type, string $referenceType, string $referenceId, string $description, array $metadata = [], int $quantity = 1, ?int $rateUnits = null): int
    {
        $row = $this->wallet->spend($businessId, $units, [
            'key' => $type.'-'.$referenceId, 'type' => $type, 'reference_type' => $referenceType, 'reference_id' => $referenceId,
            'description' => $description, 'user_id' => $userId, 'branch_id' => $branchId, 'metadata' => $metadata,
            'quantity' => $quantity, 'rate_units' => $rateUnits ?? intdiv($units, max(1, $quantity)),
        ]);
        DB::afterCommit(fn () => rescue(fn () => MemberNotifier::creditsUsed($businessId, (int) $row->balance_before, (int) $row->balance_after)));

        return (int) $row->id;
    }

    /**
     * Manual change by a platform admin. A positive number adds bought credits, a negative number removes them.
     * Reserved credits belong to running jobs, so they can never be removed. Repeating the same key changes nothing.
     * Accepts up to two decimals ("12.50").
     *
     * @return array{applied: bool, before: int, after: int}
     */
    public function adjust(int $businessId, int|string $credits, int $adminId, string $reason, string $key): array
    {
        $negative = str_starts_with(trim((string) $credits), '-');
        $units = MonthlyBundle::creditsToUnits(ltrim(trim((string) $credits), '+-'));
        if ($units === 0) {
            throw new \InvalidArgumentException('Credit adjustment cannot be zero.');
        }
        $idempotencyKey = 'admin-adjust:'.$businessId.':'.$key;
        if ($done = DB::table('credit_transactions')->where('idempotency_key', $idempotencyKey)->first()) {
            return ['applied' => false, 'before' => (int) $done->balance_before, 'after' => (int) $done->balance_after];
        }
        $event = [
            'key' => $idempotencyKey, 'type' => $negative ? 'admin_deduction' : 'admin_grant', 'reference_type' => 'admin_adjustment', 'reference_id' => $key,
            'description' => Str::limit($negative ? 'Credits corrected by Dhanode' : 'Credits added by Dhanode', 250, ''), 'user_id' => $adminId, 'metadata' => ['reason' => $reason],
        ];
        $row = $negative ? $this->wallet->remove($businessId, $units, $event) : $this->wallet->add($businessId, $units, $event);

        return ['applied' => true, 'before' => (int) $row->balance_before, 'after' => (int) $row->balance_after];
    }
}
