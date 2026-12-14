<?php

namespace App\Services\Billing;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The only place that turns an order into a paid order. It adds the bought credits or changes the plan,
 * marks the payment and the order as paid together, and issues the invoice. Orders, Payments and Invoices
 * can therefore never disagree again.
 */
final class OrderSettlementService
{
    public function __construct(private readonly InvoiceService $invoices) {}

    /** Settles a payment confirmed by the gateway. Calling it twice for the same payment changes nothing. */
    public function settleGatewayPayment(int $paymentId, array $payload): void
    {
        $settled = DB::transaction(function () use ($paymentId, $payload): bool {
            $payment = DB::table('payments')->where('id', $paymentId)->lockForUpdate()->first();
            if ($payment->status === 'paid') {
                return false;
            }
            $order = DB::table('orders')->where('id', $payment->order_id)->lockForUpdate()->first();
            if ($payment->provider === 'razorpay') {
                abort_unless(($payload['amount_minor'] ?? null) === (int) $order->total_minor
                    && ($payload['currency'] ?? null) === $order->currency
                    && $payload['link_id'] === $payment->provider_order_id
                    && $payment->business_id === $order->business_id, 422, 'Razorpay order mismatch.');
                abort_if($order->status === 'paid', 409, 'Order already settled by another payment.');
            } else {
                abort_unless((int) round(((float) ($payload['amount'] ?? 0)) * 100) === (int) $order->total_minor, 422, 'Payment amount mismatch.');
            }
            $meta = json_decode((string) $payment->provider_payload, true) ?: [];
            if ($order->status !== 'paid') {
                $this->deliver($order, $meta, (string) ($payload['payment_id'] ?? $payment->id), $payment->provider);
            }
            DB::table('payments')->where('id', $payment->id)->update([
                'provider_payment_id' => $payload['payment_id'] ?? null, 'status' => 'paid', 'paid_at' => now(), 'failed_at' => null, 'failure_reason' => null,
                'provider_payload' => json_encode(array_merge($meta, ['webhook' => $payload])), 'updated_at' => now(),
            ]);
            DB::table('orders')->where('id', $order->id)->update(['status' => 'paid', 'updated_at' => now()]);

            return true;
        });
        if ($settled) {
            $this->invoice($paymentId);
        }
    }

    /**
     * Records money that was received outside the gateway (bank transfer, UPI, cash, cheque).
     * An order that is already marked paid gets its missing payment and invoice, and its subscription when the
     * business has none. Nothing is delivered twice.
     *
     * @return array{payment_id: int, delivered: bool, subscription_added: bool}
     */
    public function recordOfflinePayment(int $orderId, string $method, string $reference, string $paidOn, int $adminId): array
    {
        $result = DB::transaction(function () use ($orderId, $method, $reference, $paidOn, $adminId): array {
            $order = DB::table('orders')->where('id', $orderId)->lockForUpdate()->first();
            if (DB::table('payments')->where('order_id', $order->id)->where('status', 'paid')->exists()) {
                throw ValidationException::withMessages(['reference' => 'This order already has a settled payment.']);
            }
            if (DB::table('payments')->where('provider', 'offline')->where('provider_payment_id', $reference)->exists()) {
                throw ValidationException::withMessages(['reference' => 'This payment reference is already used for another order.']);
            }
            $latest = DB::table('payments')->where('order_id', $order->id)->latest('id')->first();
            $meta = json_decode((string) ($latest->provider_payload ?? ''), true) ?: [];
            $deliver = $order->status !== 'paid';
            if ($deliver) {
                $this->deliver($order, $meta, $order->public_id, 'offline');
            } elseif ($order->plan_id) {
                $restored = $this->restoreSubscription($order, $paidOn);
            }
            $paymentId = DB::table('payments')->insertGetId([
                'public_id' => (string) Str::ulid(), 'business_id' => $order->business_id, 'order_id' => $order->id, 'provider' => 'offline',
                'provider_payment_id' => $reference, 'amount_minor' => $order->total_minor, 'currency' => $order->currency, 'method' => $method,
                'status' => 'paid', 'paid_at' => $paidOn,
                'provider_payload' => json_encode(['recorded_by' => $adminId, 'delivered' => $deliver] + array_intersect_key($meta, array_flip(['credit_pack_code', 'credits']))),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('payments')->where('order_id', $order->id)->where('id', '!=', $paymentId)->whereNotIn('status', ['paid', 'failed', 'cancelled'])
                ->update(['status' => 'cancelled', 'failed_at' => now(), 'failure_reason' => 'Paid outside the gateway', 'updated_at' => now()]);
            DB::table('orders')->where('id', $order->id)->update(['status' => 'paid', 'updated_at' => now()]);

            return ['payment_id' => $paymentId, 'delivered' => $deliver, 'subscription_added' => $restored ?? false];
        });
        $this->invoice($result['payment_id']);

        return $result;
    }

    /** Puts a business on a plan for one billing period. */
    public function activatePlan(int $businessId, object $plan, int $userId, string $provider): object
    {
        return DB::transaction(function () use ($businessId, $plan, $userId, $provider): object {
            $current = DB::table('subscriptions')->where('business_id', $businessId)->latest('id')->lockForUpdate()->first();
            $trialDays = (int) $plan->trial_days;
            if ($trialDays > 0 && (int) $plan->price_minor === 0 && $current) {
                throw ValidationException::withMessages(['plan_id' => 'The free trial can be used only once.']);
            }
            $end = $this->periodEnd($plan, now());
            $values = [
                'plan_id' => $plan->id, 'provider' => $provider, 'status' => 'active', 'current_period_start' => now(), 'current_period_end' => $end,
                'cancelled_at' => null, 'ends_at' => null, 'auto_renew' => false, 'updated_at' => now(),
            ];
            if ($current) {
                DB::table('subscription_changes')->insert(['subscription_id' => $current->id, 'old_plan_id' => $current->plan_id, 'new_plan_id' => $plan->id, 'change_type' => $provider, 'effective_at' => now(), 'proration_amount_minor' => 0, 'requested_by' => $userId, 'metadata' => null, 'created_at' => now(), 'updated_at' => now()]);
                DB::table('subscriptions')->where('id', $current->id)->update($values + ['starts_at' => $current->starts_at ?: now()]);

                return DB::table('subscriptions')->where('id', $current->id)->first();
            }
            $id = DB::table('subscriptions')->insertGetId($values + ['public_id' => (string) Str::ulid(), 'business_id' => $businessId, 'starts_at' => now(), 'metadata' => null, 'created_at' => now()]);

            return DB::table('subscriptions')->where('id', $id)->first();
        });
    }

    /**
     * Adds the subscription that a settled plan order should have given. The period starts on the day of the
     * order or payment, so a plan that is already over is saved as expired and not started again for free.
     */
    public function restoreSubscription(object $order, ?string $paidOn = null): bool
    {
        return DB::transaction(function () use ($order, $paidOn): bool {
            // Two runs at the same time must not add two subscriptions.
            DB::table('businesses')->where('id', $order->business_id)->lockForUpdate()->first(['id']);
            $plan = DB::table('plans')->where('id', $order->plan_id)->first();
            if (! $plan || DB::table('subscriptions')->where('business_id', $order->business_id)->exists()) {
                return false;
            }
            $start = Carbon::parse($paidOn ?: $order->created_at ?: now());
            $end = $this->periodEnd($plan, $start);
            DB::table('subscriptions')->insert([
                'public_id' => (string) Str::ulid(), 'business_id' => $order->business_id, 'plan_id' => $plan->id, 'provider' => 'paid_order',
                'status' => $end->isFuture() ? 'active' : 'expired', 'starts_at' => $start, 'current_period_start' => $start, 'current_period_end' => $end,
                'ends_at' => $end->isFuture() ? null : $end, 'auto_renew' => false, 'metadata' => json_encode(['restored_from_order' => $order->public_id]),
                'created_at' => now(), 'updated_at' => now(),
            ]);

            return true;
        });
    }

    /** Unpaid orders past their time limit. */
    public function overdueOrders(): Builder
    {
        return DB::table('orders')->where(fn ($q) => $q
            ->where(fn ($gateway) => $gateway->where('status', 'pending')->where('created_at', '<', now()->subHours(max(1, (int) config('billing.gateway_order_expiry_hours')))))
            ->orWhere(fn ($manual) => $manual->where('status', 'pending_payment')->where('created_at', '<', now()->subHours(max(1, (int) config('billing.manual_order_expiry_hours'))))));
    }

    /** Closes orders nobody paid. The gateway may still confirm a late payment: that order becomes paid then. */
    public function expireUnpaid(): int
    {
        $count = 0;
        $this->overdueOrders()->select('id')->orderBy('id')->chunkById(200, function ($orders) use (&$count): void {
                foreach ($orders as $order) {
                    $count += DB::transaction(function () use ($order): int {
                        $changed = DB::table('orders')->where('id', $order->id)->whereIn('status', ['pending', 'pending_payment'])->update(['status' => 'expired', 'updated_at' => now()]);
                        if ($changed) {
                            DB::table('payments')->where('order_id', $order->id)->whereNotIn('status', ['paid', 'failed', 'cancelled'])
                                ->update(['status' => 'cancelled', 'failed_at' => now(), 'failure_reason' => 'Not paid in time', 'updated_at' => now()]);
                        }

                        return $changed;
                    });
                }
            });

        return $count;
    }

    private function periodEnd(object $plan, Carbon $start): Carbon
    {
        return match (true) {
            (int) $plan->trial_days > 0 && (int) $plan->price_minor === 0 => $start->copy()->addDays((int) $plan->trial_days),
            in_array($plan->billing_interval, ['year', 'yearly', 'annual'], true) => $start->copy()->addYear(),
            default => $start->copy()->addMonth(),
        };
    }

    private function deliver(object $order, array $meta, string $key, string $provider): void
    {
        if ($order->plan_id) {
            $plan = DB::table('plans')->where('id', $order->plan_id)->first();
            $this->activatePlan((int) $order->business_id, $plan, (int) $order->user_id, 'paid_order');
        } else {
            $this->addCredits($order, $this->credits($order, $meta), $meta, $key, $provider);
        }
        if ($order->coupon_id) {
            DB::table('coupon_uses')->insert(['coupon_id' => $order->coupon_id, 'business_id' => $order->business_id, 'order_id' => $order->id, 'discount_minor' => $order->discount_minor, 'used_at' => now()]);
            // usage_count is a text column, and PostgreSQL cannot add 1 to text. Read, add, write under a lock.
            $coupon = DB::table('coupons')->where('id', $order->coupon_id)->lockForUpdate()->first(['id', 'usage_count']);
            DB::table('coupons')->where('id', $coupon->id)->update(['usage_count' => (int) $coupon->usage_count + 1]);
        }
    }

    private function credits(object $order, array $meta): int
    {
        $credits = (int) ($meta['credits'] ?? 0);
        if ($credits < 1) {
            // Orders made on the website before this change kept the number of credits only in the audit log.
            $logged = DB::table('audit_logs')->where('business_id', $order->business_id)->where('event', 'credit_order.created_pending_payment')->orderByDesc('id')->pluck('new_values')
                ->map(fn ($json) => json_decode((string) $json, true) ?: [])->firstWhere('order_number', $order->order_number);
            $credits = (int) ($logged['credits'] ?? 0);
        }
        if ($credits < 1) {
            throw ValidationException::withMessages(['reference' => 'The number of credits in this order is not known. Use "Adjust credits" on the business page instead.']);
        }

        return $credits;
    }

    private function addCredits(object $order, int $credits, array $meta, string $key, string $provider): void
    {
        $wallet = DB::table('credit_wallets')->where('business_id', $order->business_id)->lockForUpdate()->first();
        if (! $wallet) {
            DB::table('credit_wallets')->insert(['business_id' => $order->business_id, 'balance' => 0, 'reserved_balance' => 0, 'lifetime_purchased' => 0, 'lifetime_consumed' => 0, 'version' => 1, 'created_at' => now(), 'updated_at' => now()]);
            $wallet = DB::table('credit_wallets')->where('business_id', $order->business_id)->lockForUpdate()->first();
        }
        $after = (int) $wallet->balance + $credits;
        DB::table('credit_wallets')->where('id', $wallet->id)->update(['balance' => $after, 'lifetime_purchased' => $wallet->lifetime_purchased + $credits, 'last_transaction_at' => now(), 'version' => $wallet->version + 1, 'updated_at' => now()]);
        DB::table('credit_transactions')->insert([
            'public_id' => (string) Str::ulid(), 'business_id' => $order->business_id, 'wallet_id' => $wallet->id, 'transaction_type' => 'purchase', 'direction' => 'credit',
            'credits' => $credits, 'balance_before' => $wallet->balance, 'balance_after' => $after, 'reference_type' => 'order', 'reference_id' => $order->public_id,
            'idempotency_key' => $provider.':'.$key, 'description' => $provider === 'offline' ? 'Credit purchase (offline payment)' : ucfirst($provider).' credit purchase',
            'created_by' => $order->user_id, 'metadata' => json_encode($meta), 'created_at' => now(),
        ]);
    }

    private function invoice(int $paymentId): void
    {
        try {
            $this->invoices->issueForPayment($paymentId);
        } catch (\Throwable $e) {
            // The money is already recorded. The platform team can create the invoice from the payment page.
            Log::error('Invoice was not created for a settled payment.', ['payment_id' => $paymentId, 'error' => $e->getMessage()]);
        }
    }
}
