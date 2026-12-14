<?php

namespace App\Services\Billing;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Compares orders with the money, invoices and subscriptions behind them. It finishes what can be proven
 * from the records. It never marks an order as paid: a person records a missing payment on the order page.
 */
final class BillingReconciliationService
{
    public function __construct(private readonly OrderSettlementService $orders, private readonly InvoiceService $invoices) {}

    /** Paid orders with a settled payment behind them, or with nothing to pay. Revenue counts only these. */
    public function settledOrders(): Builder
    {
        return DB::table('orders')->where('orders.status', 'paid')
            ->where(fn ($q) => $q->where('orders.total_minor', '<=', 0)->orWhereExists($this->settledPayment(...)));
    }

    /** Orders marked paid without a settled payment. */
    public function unreconciledOrders(): Builder
    {
        return DB::table('orders')->where('orders.status', 'paid')->where('orders.total_minor', '>', 0)->whereNotExists($this->settledPayment(...));
    }

    /** Settled plan orders of businesses that never got a subscription. */
    public function planOrdersWithoutSubscription(): Builder
    {
        return $this->settledOrders()->whereNotNull('orders.plan_id')
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('subscriptions')->whereColumn('subscriptions.business_id', 'orders.business_id'));
    }

    public function paymentsWithoutInvoice(): Builder
    {
        return DB::table('payments')->where('payments.status', 'paid')->where('payments.amount_minor', '>', 0)
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('invoices')->whereColumn('invoices.order_id', 'payments.order_id'));
    }

    /** @return array{overdue: int, invoices: int, subscriptions: int, unreconciled: int} */
    public function summary(): array
    {
        return [
            'overdue' => $this->orders->overdueOrders()->count(),
            'invoices' => $this->paymentsWithoutInvoice()->distinct()->count('payments.order_id'),
            'subscriptions' => $this->planOrdersWithoutSubscription()->distinct()->count('orders.business_id'),
            'unreconciled' => $this->unreconciledOrders()->count(),
        ];
    }

    /** @return array{overdue: int, invoices: int, subscriptions: int, unreconciled: int} what was done, and what still needs a person */
    public function run(): array
    {
        $done = ['overdue' => $this->orders->expireUnpaid(), 'invoices' => 0, 'subscriptions' => 0];
        foreach ($this->paymentsWithoutInvoice()->orderBy('payments.id')->get(['payments.id', 'payments.order_id'])->unique('order_id') as $payment) {
            $done['invoices'] += $this->invoices->issueForPayment((int) $payment->id) ? 1 : 0;
        }
        // The newest plan order decides which plan the business is on.
        foreach ($this->planOrdersWithoutSubscription()->orderByDesc('orders.id')->get(['orders.*'])->unique('business_id') as $order) {
            $done['subscriptions'] += $this->orders->restoreSubscription($order) ? 1 : 0;
        }

        return $done + ['unreconciled' => $this->unreconciledOrders()->count()];
    }

    private function settledPayment(Builder $query): void
    {
        $query->selectRaw('1')->from('payments')->whereColumn('payments.order_id', 'orders.id')->where('payments.status', 'paid');
    }
}
