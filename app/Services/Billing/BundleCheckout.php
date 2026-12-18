<?php

namespace App\Services\Billing;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Builds Monthly Bundle orders. Every order keeps its bill lines (base fee, add-ons, top-up) as separate amounts,
 * in one currency, using the published fee in that currency. INR totals are never converted to USD.
 */
final class BundleCheckout
{
    public function __construct(private readonly CheckoutCoupons $coupons, private readonly PackageGst $gst) {}

    public function packagePreview(int $businessId, string $code, string $currency, array $addOns, ?string $couponCode): array
    {
        $at = now();
        $built = $this->buildPackage($businessId, $code, $currency, $addOns, '', $couponCode, $at);

        return $built['summary'] + ['quote' => Crypt::encryptString(json_encode([
            'business' => $businessId, 'at' => $at->timestamp, 'price' => $this->fingerprint($built),
        ]))];
    }

    /**
     * Launch, Grow or Scale for one month, with optional add-ons. Empire is sold by quote only.
     * An upgrade during a paid cycle takes the unused value of that cycle off the price (Refund and Cancellation
     * Policy, section 2). A renewal or downgrade starts on the next billing date, so only one can wait in line.
     *
     * @param array<string, int> $addOns
     */
    public function packageOrder(int $businessId, string $code, string $currency, array $addOns, string $key, ?string $couponCode = null, ?string $quote = null): array
    {
        $review = null;
        if ($quote !== null) {
            try {
                $review = json_decode(Crypt::decryptString($quote), true);
            } catch (DecryptException) {
                $this->reviewAgain();
            }
            if (($review['business'] ?? null) !== $businessId || ($review['at'] ?? 0) < now()->subMinutes(15)->timestamp) {
                $this->reviewAgain();
            }
        }

        $at = $review ? Carbon::createFromTimestamp($review['at']) : now();
        $built = $this->buildPackage($businessId, $code, $currency, $addOns, $key, $couponCode, $at);
        if ($review && ($review['price'] ?? null) !== $this->fingerprint($built)) {
            $this->reviewAgain();
        }

        return $built;
    }

    private function buildPackage(int $businessId, string $code, string $currency, array $addOns, string $key, ?string $couponCode, Carbon $at): array
    {
        if (! MonthlyBundle::has($code) || ! in_array($code, MonthlyBundle::checkoutCodes(), true)) {
            throw ValidationException::withMessages(['plan_id' => MonthlyBundle::has($code) && MonthlyBundle::isCustomQuote($code)
                ? 'Empire is sold by custom quote. Use "Request a quote" and our sales team will contact you.' : 'Choose Launch, Grow or Scale.']);
        }
        $currency = $this->currency($currency);
        $items = [$this->line('base', MonthlyBundle::name($code).' monthly fee', 1, MonthlyBundle::price($code, $currency), ['code' => $code])];
        $items = array_merge($items, $this->addOnLines($addOns, $currency));
        $plan = DB::table('plans')->where('code', $code)->firstOrFail();
        $account = BillingAccount::forBusiness($businessId);
        $changes = app(PlanChanges::class);
        $change = $changes->kind($account, $code);
        if (in_array($change, [PlanChanges::RENEW, PlanChanges::DOWNGRADE], true) && $changes->queuedCycle($account)) {
            throw ValidationException::withMessages(['plan_id' => 'Your next month is already paid. You can renew or change the package after it starts on '
                .\App\Support\IndiaTime::show($account->subscription->current_period_end, '-', 'd M Y').'.']);
        }
        if ($change === PlanChanges::UPGRADE) {
            $due = array_sum(array_column($items, 'amount_minor'));
            $credit = min($changes->unusedValue($account, $currency, $at), max(0, $due - $this->minimumTopUp($currency)));
            if ($credit > 0) {
                $items[] = $this->line('credit', 'Unused value of your '.$account->packageName().' month', 1, -$credit, ['from' => $account->planCode]);
            }
        }

        $built = $this->order($items, $currency, 'SUB-'.Str::upper($key), 'subscription_change', ['plan_id' => $plan->id], ['plan_code' => $code, 'change' => $change],
            'Dhanode '.MonthlyBundle::name($code).' package');
        $order = $built['order'];
        [$coupon, $discount] = $this->coupons->price($businessId, CheckoutCoupons::PACKAGE, $currency, $order['subtotal_minor'], $couponCode);
        $taxable = $order['subtotal_minor'] - $discount;
        $taxLines = $this->gst->lines($businessId, $currency, $taxable);
        $tax = array_sum(array_column($taxLines, 'amount_minor'));
        $total = $taxable + $tax;
        $minimum = $currency === 'INR' && app(CheckoutService::class)->provider() === 'instamojo'
            ? max(900, $this->minimumTopUp($currency)) : $this->minimumTopUp($currency);
        if ($coupon && $total < $minimum) {
            throw ValidationException::withMessages(['coupon_code' => 'The amount after discount must be at least '.MonthlyBundle::money($minimum, $currency).'.']);
        }

        $built['order'] = array_replace($order, ['coupon_id' => $coupon?->id, 'discount_minor' => $discount,
            'tax_minor' => $tax, 'total_minor' => $total, 'line_items' => json_encode(array_merge($items, $taxLines))]);
        $built['summary'] = ['plan' => $code, 'plan_name' => $plan->name, 'currency' => $currency, 'items' => $items,
            'subtotal_minor' => $order['subtotal_minor'], 'discount_minor' => $discount, 'taxable_minor' => $taxable,
            'tax_minor' => $tax, 'tax_lines' => $taxLines, 'total_minor' => $total,
            'coupon' => $coupon ? ['code' => $coupon->code, 'discount_percent' => CheckoutCoupons::percent($coupon)] : null];

        return $built;
    }

    private function fingerprint(array $built): string
    {
        return hash('sha256', json_encode([$built['summary'], $built['order']['coupon_id'], $built['meta']]));
    }

    private function reviewAgain(): never
    {
        throw ValidationException::withMessages(['quote' => 'Your payment quote changed or expired. Review the updated total before continuing.']);
    }

    /** Extra users, WhatsApp numbers or branches for the current cycle, in the cycle's currency. */
    public function addOnOrder(int $businessId, array $addOns, string $key): array
    {
        $account = BillingAccount::forBusiness($businessId);
        if (! $account->live() || $account->onTrial() || ! in_array($account->planCode, MonthlyBundle::checkoutCodes(), true)) {
            throw ValidationException::withMessages(['add_ons' => 'Add-ons can be bought on Launch, Grow or Scale. Choose a package first.']);
        }
        $items = $this->addOnLines($addOns, $account->currency());
        if (! $items) {
            throw ValidationException::withMessages(['add_ons' => 'Choose at least one extra user, WhatsApp number or branch.']);
        }

        return $this->order($items, $account->currency(), 'ADD-'.Str::upper($key), 'add_on', [], ['add_ons' => array_column($items, 'quantity', 'resource')],
            'Dhanode add-ons for '.$account->packageName());
    }

    /**
     * A wallet top-up: ₹1 = 1 credit, $1 = 80 credits. During a cycle the top-up uses the cycle's currency.
     * The amount is never below the online payment minimum; anything above the need stays in the wallet.
     */
    public function topUpOrder(int $businessId, int $amountMinor, ?string $currency, string $key): array
    {
        $account = BillingAccount::forBusiness($businessId);
        $currency = $account->live() && ! $account->onTrial() ? $account->currency() : $this->currency($currency ?? 'INR');
        $minimum = $this->minimumTopUp($currency);
        if ($amountMinor < $minimum) {
            throw ValidationException::withMessages(['amount' => 'The smallest online top-up is '.MonthlyBundle::money($minimum, $currency).'.']);
        }
        $maximum = $this->maximumTopUp($currency);
        if ($amountMinor > $maximum) {
            throw ValidationException::withMessages(['amount' => 'The largest top-up at one time is '.MonthlyBundle::money($maximum, $currency).'. For more, top up again or contact us.']);
        }
        $units = MonthlyBundle::unitsForPayment($amountMinor, $currency);
        $items = [$this->line('top_up', 'Wallet top-up: '.MonthlyBundle::credits($units).' credits', 1, $amountMinor, ['units' => $units])];

        return $this->order($items, $currency, 'CR-'.Str::upper($key), 'credit_top_up', [], ['units' => $units], 'Dhanode wallet top-up');
    }

    /** The payment that covers a shortfall: the gap rounded up to a paisa or cent, then at least the online minimum. */
    public function topUpForShortfall(int $gapUnits, string $currency): array
    {
        $needed = MonthlyBundle::topUpForGap($gapUnits, $currency);

        return ['needed_minor' => $needed, 'charge_minor' => max($needed, $this->minimumTopUp($currency)), 'currency' => $currency];
    }

    public function minimumTopUp(string $currency): int
    {
        return max(1, (int) config('billing.minimum_top_up_minor.'.$this->currency($currency), 100));
    }

    public function maximumTopUp(string $currency): int
    {
        return max($this->minimumTopUp($currency), (int) config('billing.maximum_top_up_minor.'.$this->currency($currency), 50000000));
    }

    /** @param array<string, int> $addOns @return array<int, array<string, mixed>> */
    private function addOnLines(array $addOns, string $currency): array
    {
        $lines = [];
        foreach (MonthlyBundle::addOns() as $resource => $addOn) {
            $quantity = (int) ($addOns[$resource] ?? 0);
            if ($quantity < 0 || $quantity > 500) {
                throw ValidationException::withMessages(['add_ons.'.$resource => 'Choose between 0 and 500 extra '.strtolower($addOn['name']).'s.']);
            }
            if ($quantity > 0) {
                $lines[] = $this->line('add_on', $addOn['name'], $quantity, MonthlyBundle::addOnPrice($resource, $currency), ['resource' => $resource]);
            }
        }

        return $lines;
    }

    /** @param array<string, mixed> $extra @return array<string, mixed> */
    private function line(string $type, string $name, int $quantity, int $unitMinor, array $extra = []): array
    {
        return ['type' => $type, 'name' => $name, 'quantity' => $quantity, 'unit_minor' => $unitMinor, 'amount_minor' => $quantity * $unitMinor] + $extra;
    }

    /** @return array{order: array<string, mixed>, meta: array<string, mixed>, purpose: string} */
    private function order(array $items, string $currency, string $number, string $type, array $order, array $meta, string $purpose): array
    {
        $total = array_sum(array_column($items, 'amount_minor'));

        return ['order' => $order + ['order_number' => $number, 'order_type' => $type, 'subtotal_minor' => $total, 'discount_minor' => 0, 'total_minor' => $total,
            'currency' => $currency, 'line_items' => json_encode($items)], 'meta' => $meta + ['bundle_version' => MonthlyBundle::version()], 'purpose' => $purpose.' '.$number];
    }

    private function currency(string $currency): string
    {
        try {
            return MonthlyBundle::currency($currency);
        } catch (\InvalidArgumentException) {
            throw ValidationException::withMessages(['currency' => 'Choose INR or USD.']);
        }
    }
}
