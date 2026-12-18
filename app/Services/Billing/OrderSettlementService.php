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
                    && ($payload['qr_id'] ?? $payload['link_id'] ?? null) === $payment->provider_order_id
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
                'provider_payment_id' => $payload['payment_id'] ?? null, 'method' => isset($payload['qr_id']) ? 'upi' : $payment->method,
                'status' => 'paid', 'paid_at' => now(), 'failed_at' => null, 'failure_reason' => null,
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

    /**
     * Puts the account on a package for one billing cycle, in one currency, with its add-ons. Paying the same
     * package again, or a smaller one (a downgrade), while a paid cycle runs queues the next cycle, so no paid day is
     * lost. A bigger package (an upgrade) starts at once; checkout already took the unused value off its price.
     * Paying for a package also undoes a cancellation. The free trial is once per account.
     *
     * @param array<string, int> $addOns
     */
    public function activatePlan(int $businessId, object $plan, int $userId, string $provider, string $currency = 'INR', array $addOns = [], ?string $order = null): object
    {
        return DB::transaction(function () use ($businessId, $plan, $userId, $provider, $currency, $addOns, $order): object {
            $account = BillingAccount::forBusiness($businessId);
            DB::table('businesses')->where('id', $account->mainBusinessId)->lockForUpdate()->first(['id']);
            $current = $account->subscription ? DB::table('subscriptions')->where('id', $account->subscription->id)->lockForUpdate()->first() : null;
            // Empire is never self-service: it starts only from an agreed quote, set up by Dhanode.
            if (MonthlyBundle::has((string) $plan->code) && MonthlyBundle::isCustomQuote((string) $plan->code) && $provider !== 'quote') {
                throw ValidationException::withMessages(['plan_id' => 'Empire is sold by custom quote. Please request a quote.']);
            }
            $isTrial = (int) $plan->trial_days > 0 && (int) $plan->price_minor === 0;
            if ($isTrial && DB::table('subscriptions')->whereIn('business_id', $account->businessIds)->exists()) {
                throw ValidationException::withMessages(['plan_id' => 'The free trial can be used only once.']);
            }
            $currency = MonthlyBundle::currency($currency);
            $addOns = array_filter(array_map('intval', array_intersect_key($addOns, MonthlyBundle::addOns())), fn ($quantity) => $quantity > 0);
            $change = PlanChanges::NEW;
            if ($current && ! $isTrial && BillingAccount::isLive($current)) {
                $change = (int) $current->plan_id === (int) $plan->id ? PlanChanges::RENEW
                    : (MonthlyBundle::has((string) $plan->code) ? app(PlanChanges::class)->kind($account, (string) $plan->code) : PlanChanges::NEW);
            }
            // A downgrade the customer paid for waits for the next billing date. A plan set by Dhanode staff applies at once.
            if ($change === PlanChanges::RENEW || ($change === PlanChanges::DOWNGRADE && $provider === 'paid_order')) {
                app(BillingCycles::class)->queue($current, (int) $plan->id, $currency, $addOns, $userId, (string) $order);
                DB::table('subscriptions')->where('id', $current->id)->update(['cancelled_at' => null, 'ends_at' => null, 'updated_at' => now()]);

                return DB::table('subscriptions')->where('id', $current->id)->first();
            }
            $values = [
                'plan_id' => $plan->id, 'currency' => $currency, 'add_ons' => json_encode($addOns), 'provider' => $provider, 'status' => 'active',
                'current_period_start' => now(), 'current_period_end' => $this->periodEnd($plan, now()),
                'cancelled_at' => null, 'ends_at' => null, 'auto_renew' => false, 'updated_at' => now(),
            ];
            if ($current) {
                $credit = $order ? -array_sum(array_column(array_filter($this->items((object) ['line_items' => DB::table('orders')->where('order_number', $order)->value('line_items')]), fn ($line) => ($line['type'] ?? '') === 'credit'), 'amount_minor')) : 0;
                DB::table('subscription_changes')->insert(['subscription_id' => $current->id, 'old_plan_id' => $current->plan_id, 'new_plan_id' => $plan->id, 'change_type' => $change === PlanChanges::UPGRADE ? 'upgrade' : $provider, 'effective_at' => now(), 'proration_amount_minor' => $credit, 'requested_by' => $userId, 'metadata' => $order ? json_encode(['order' => $order]) : null, 'created_at' => now(), 'updated_at' => now()]);
                $meta = json_decode((string) $current->metadata, true) ?: [];
                unset($meta['add_ons_next']); // The add-ons were chosen again with this payment.
                DB::table('subscriptions')->where('id', $current->id)->update($values + ['starts_at' => $current->starts_at ?: now(), 'metadata' => $meta ? json_encode($meta) : null]);

                return DB::table('subscriptions')->where('id', $current->id)->first();
            }
            $id = DB::table('subscriptions')->insertGetId($values + ['public_id' => (string) Str::ulid(), 'business_id' => $account->mainBusinessId, 'starts_at' => now(), 'metadata' => null, 'created_at' => now()]);

            return DB::table('subscriptions')->where('id', $id)->first();
        });
    }

    /** Adds extra users, WhatsApp numbers or branches to the current cycle. */
    private function addAddOns(object $order, array $items): void
    {
        $account = BillingAccount::forBusiness((int) $order->business_id);
        if (! $account->subscription) {
            throw ValidationException::withMessages(['reference' => 'This account has no package to add extras to.']);
        }
        $subscription = DB::table('subscriptions')->where('id', $account->subscription->id)->lockForUpdate()->first();
        $current = json_decode((string) $subscription->add_ons, true) ?: [];
        foreach ($items as $item) {
            if (($item['type'] ?? null) === 'add_on' && MonthlyBundle::isAddOn((string) $item['resource'])) {
                $current[$item['resource']] = (int) ($current[$item['resource']] ?? 0) + max(0, (int) $item['quantity']);
            }
        }
        DB::table('subscriptions')->where('id', $subscription->id)->update(['add_ons' => json_encode($current), 'updated_at' => now()]);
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
                'public_id' => (string) Str::ulid(), 'business_id' => $order->business_id, 'plan_id' => $plan->id, 'currency' => $order->currency ?: 'INR', 'provider' => 'paid_order',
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
            $addOns = collect($this->items($order))->where('type', 'add_on')->mapWithKeys(fn ($item) => [$item['resource'] => (int) $item['quantity']])->all();
            $this->activatePlan((int) $order->business_id, $plan, (int) $order->user_id, 'paid_order', $order->currency ?: 'INR', $addOns, $order->order_number);
        } elseif ($order->order_type === 'add_on') {
            $this->addAddOns($order, $this->items($order));
        } else {
            $this->addCredits($order, $this->units($order, $meta), $meta, $key, $provider);
        }
        if ($order->coupon_id) {
            DB::table('coupon_uses')->insert(['coupon_id' => $order->coupon_id, 'business_id' => $order->business_id, 'order_id' => $order->id, 'discount_minor' => $order->discount_minor, 'used_at' => now()]);
            // usage_count is a text column, and PostgreSQL cannot add 1 to text. Read, add, write under a lock.
            $coupon = DB::table('coupons')->where('id', $order->coupon_id)->lockForUpdate()->first(['id', 'usage_count']);
            DB::table('coupons')->where('id', $coupon->id)->update(['usage_count' => (int) $coupon->usage_count + 1]);
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function items(object $order): array
    {
        return json_decode((string) ($order->line_items ?? ''), true) ?: [];
    }

    /** Wallet units bought by this order: a top-up (₹1 = 1 credit, $1 = 80 credits) or an older credit pack. */
    private function units(object $order, array $meta): int
    {
        if ((int) ($meta['units'] ?? 0) > 0) {
            return (int) $meta['units'];
        }
        $topUp = collect($this->items($order))->firstWhere('type', 'top_up');
        if ($topUp && (int) ($topUp['units'] ?? 0) > 0) {
            return (int) $topUp['units'];
        }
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

        return $credits * MonthlyBundle::UNITS_PER_CREDIT;
    }

    private function addCredits(object $order, int $units, array $meta, string $key, string $provider): void
    {
        $topUp = isset($meta['units']) || collect($this->items($order))->contains('type', 'top_up');
        app(BundleWallet::class)->add((int) $order->business_id, $units, [
            'key' => $provider.':'.$key, 'type' => $topUp ? 'top_up' : 'purchase', 'reference_type' => 'order', 'reference_id' => $order->public_id,
            'description' => ($topUp ? 'Wallet top-up' : 'Credit purchase').($provider === 'offline' ? ' (offline payment)' : ' via '.ucfirst($provider)),
            'user_id' => $order->user_id, 'metadata' => $meta,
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
