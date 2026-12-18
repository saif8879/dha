<?php

namespace App\Services\Billing;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class CheckoutCoupons
{
    public const PACKAGE = 'package';
    public const CREDITS = 'credits';
    public const BOTH = 'both';

    public static function scope(object $coupon): string
    {
        return (json_decode((string) ($coupon->config ?? ''), true)['scope'] ?? self::CREDITS);
    }

    public static function percent(object $coupon): float
    {
        return self::basisPoints($coupon) / 100;
    }

    /** @return array{0: ?object, 1: int} */
    public function price(int $businessId, string $scope, string $currency, int $subtotal, ?string $code): array
    {
        if (blank($code)) {
            return [null, 0];
        }

        $coupon = DB::table('coupons')->whereRaw('UPPER(code) = ?', [Str::upper(trim($code))])->first();
        $this->validate($coupon, $businessId, $scope, $currency, $subtotal);

        return [$coupon, $this->discount($coupon, $subtotal)];
    }

    /** Recheck the coupon with a row lock just before inserting an order. The order holds a use until checkout closes. */
    public function reserve(int $businessId, array $order): void
    {
        if (empty($order['coupon_id'])) {
            return;
        }

        $coupon = DB::table('coupons')->where('id', $order['coupon_id'])->lockForUpdate()->first();
        $scope = $order['order_type'] === 'subscription_change' ? self::PACKAGE : self::CREDITS;
        $this->validate($coupon, $businessId, $scope, $order['currency'], $order['subtotal_minor'], true);
        if ($this->discount($coupon, $order['subtotal_minor']) !== $order['discount_minor']) {
            $this->reject('The coupon discount changed. Review your total and try again.');
        }
    }

    private function validate(?object $coupon, int $businessId, string $scope, string $currency, int $subtotal, bool $pending = false): void
    {
        $now = now();
        if (! $coupon || ! $coupon->is_active || $coupon->discount_type !== 'percentage'
            || ($coupon->starts_at && Carbon::parse($coupon->starts_at)->gt($now))
            || ($coupon->expires_at && Carbon::parse($coupon->expires_at)->lt($now))) {
            $this->reject('Coupon is invalid or expired.');
        }
        if (! in_array(self::scope($coupon), [$scope, self::BOTH], true)) {
            $this->reject('This coupon is for a different type of purchase.');
        }
        if ($currency !== 'INR' && ((int) $coupon->minimum_order_minor || (int) $coupon->max_discount_minor)) {
            $this->reject('This coupon is available for INR payments.');
        }
        if ($subtotal < (int) $coupon->minimum_order_minor) {
            $this->reject('This order does not meet the coupon minimum.');
        }

        $held = DB::table('orders')->where('coupon_id', $coupon->id)->whereIn('status', ['pending', 'pending_payment']);
        if ($coupon->usage_limit && ((int) $coupon->usage_count + ($pending ? $held->count() : 0)) >= (int) $coupon->usage_limit) {
            $this->reject('Coupon usage limit reached.');
        }
        if ($coupon->per_business_limit) {
            $used = DB::table('coupon_uses')->where('coupon_id', $coupon->id)->where('business_id', $businessId)->count();
            $reserved = $pending ? $held->where('business_id', $businessId)->count() : 0;
            if ($used + $reserved >= (int) $coupon->per_business_limit) {
                $this->reject($reserved ? 'This business already has an open order with this coupon. Check your orders.' : 'Coupon already used for this business.');
            }
        }
    }

    private function discount(object $coupon, int $subtotal): int
    {
        $discount = intdiv($subtotal * self::basisPoints($coupon), 10000);

        return (int) $coupon->max_discount_minor ? min($discount, (int) $coupon->max_discount_minor) : $discount;
    }

    private static function basisPoints(object $coupon): int
    {
        return min(10000, max(0, (int) ($coupon->discount_basis_points ?? ((int) $coupon->discount_value * 100))));
    }

    private function reject(string $message): never
    {
        throw ValidationException::withMessages(['coupon_code' => $message]);
    }
}
