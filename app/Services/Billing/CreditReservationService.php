<?php

namespace App\Services\Billing;

use App\Models\CreditReservation;
use App\Services\Notifications\MemberNotifier;
use Illuminate\Support\Facades\DB;

/** Holds whole credits for a job that is charged when it finishes. Backed by the account wallet (BundleWallet). */
class CreditReservationService
{
    public function __construct(private readonly BundleWallet $wallet) {}

    public function reserve(int $businessId, int $credits, string $purpose, string $referenceType, string $referenceId, string $key): CreditReservation
    {
        return $this->wallet->reserve($businessId, $credits * MonthlyBundle::UNITS_PER_CREDIT, $purpose, $referenceType, $referenceId, $key);
    }

    public function consume(int $reservationId, int $credits, ?int $branchId, int $userId, string $type, string $referenceType, string $referenceId, string $description, array $metadata = []): int
    {
        $units = $credits * MonthlyBundle::UNITS_PER_CREDIT;
        $row = $this->wallet->consume($reservationId, $units, [
            'key' => $type.'-'.$referenceId, 'type' => $type, 'reference_type' => $referenceType, 'reference_id' => $referenceId,
            'description' => $description, 'user_id' => $userId, 'branch_id' => $branchId, 'metadata' => $metadata, 'quantity' => 1, 'rate_units' => $units,
        ]);
        $businessId = (int) $row->business_id;
        $after = (int) $row->balance_after;
        DB::afterCommit(fn () => rescue(fn () => MemberNotifier::creditsUsed($businessId, $after + $credits, $after)));

        return (int) $row->id;
    }

    public function release(?int $id): void
    {
        $this->wallet->release($id);
    }
}
