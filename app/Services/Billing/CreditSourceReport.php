<?php

namespace App\Services\Billing;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Splits credits into bought and added without payment. Bought means a credit order with a settled payment.
 * Everything else the business ever had was added by Dhanode, or has no recorded payment. The two numbers
 * together are always the used credits plus the balance, as on the owner's wallet page.
 */
final class CreditSourceReport
{
    public function __construct(private readonly BillingReconciliationService $billing) {}

    /** @return array{bought: int, bought_minor: int, granted: int} */
    public function totals(): array
    {
        $bought = (int) $this->purchases()->sum('credits');
        $ever = (int) DB::table('credit_wallets')->sum('balance') + (int) DB::table('credit_wallets')->sum('lifetime_consumed');

        return [
            'bought' => $bought,
            'bought_minor' => (int) $this->billing->settledOrders()->whereNull('orders.plan_id')->sum('orders.total_minor'),
            'granted' => max(0, $ever - $bought),
        ];
    }

    /** Adds `bought` and `granted` to each wallet row. */
    public function addTo(Collection $wallets): void
    {
        $bought = $this->purchases()->whereIn('business_id', $wallets->pluck('business_id'))->groupBy('business_id')
            ->selectRaw('business_id, SUM(credits) as credits')->pluck('credits', 'business_id');
        foreach ($wallets as $wallet) {
            $wallet->bought = (int) ($bought[$wallet->business_id] ?? 0);
            $wallet->granted = max(0, (int) $wallet->balance + (int) $wallet->lifetime_consumed - $wallet->bought);
        }
    }

    private function purchases(): Builder
    {
        return DB::table('credit_transactions')->where('transaction_type', 'purchase')->where('direction', 'credit')->where('reference_type', 'order')
            ->whereIn('reference_id', $this->billing->settledOrders()->whereNull('orders.plan_id')->select('orders.public_id'));
    }
}
