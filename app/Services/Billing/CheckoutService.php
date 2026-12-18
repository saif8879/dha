<?php

namespace App\Services\Billing;

use App\Models\User;
use App\Services\Payments\InstamojoGateway;
use App\Services\Payments\RazorpayGateway;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Starts an online payment for an order. Shared by the app and the website so both give the same checkout. */
final class CheckoutService
{
    public function __construct(
        private readonly InstamojoGateway $gateway,
        private readonly RazorpayGateway $razorpay,
        private readonly CheckoutCoupons $coupons,
    ) {}

    public function provider(): ?string
    {
        $selected = config('services.payment_gateway', 'auto');
        if (in_array($selected, ['auto', 'razorpay'], true) && $this->razorpay->configured()) {
            return 'razorpay';
        }

        return in_array($selected, ['auto', 'instamojo'], true) && config('services.instamojo.enabled') ? 'instamojo' : null;
    }

    public function available(): bool
    {
        return $this->provider() !== null;
    }

    public function qrAvailable(string $currency): bool
    {
        return $currency === 'INR' && config('services.razorpay.direct_qr', true) && $this->provider() === 'razorpay';
    }

    /** @param array<string, mixed> $order @param array<string, mixed> $meta @return array{0: object, 1: object} */
    public function open(int $businessId, int $userId, string $key, array $order, array $meta): array
    {
        return DB::transaction(function () use ($businessId, $userId, $key, $order, $meta): array {
            $provider = $this->provider();
            abort_unless($provider, 503, 'Online payments are temporarily unavailable.');
            // USD goes through Razorpay only, and only while international payments are switched on.
            abort_if($order['currency'] !== 'INR' && ($provider !== 'razorpay' || ! config('billing.usd_checkout')), 422, 'USD payments are temporarily unavailable. Please contact us.');
            DB::table('businesses')->where('id', $businessId)->lockForUpdate()->first(['id']);
            $existing = DB::table('payments')->where('business_id', $businessId)->where('provider_payload->idempotency_key', $key)->first();
            if ($existing) {
                $original = DB::table('orders')->where('id', $existing->order_id)->first();
                $stored = json_decode($existing->provider_payload, true);
                abort_unless($this->matches($original, $userId, $order)
                    && ($stored['credit_pack_code'] ?? null) === ($meta['credit_pack_code'] ?? null),
                    409, 'This idempotency key belongs to another purchase.');

                return [$original, $existing];
            }
            $orderId = $this->createOrder($businessId, $userId, $order, 'pending');
            $paymentId = DB::table('payments')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $businessId, 'order_id' => $orderId, 'provider' => $provider, 'amount_minor' => $order['total_minor'], 'currency' => $order['currency'], 'status' => 'initiated', 'provider_payload' => json_encode($meta + ['idempotency_key' => $key]), 'created_at' => now(), 'updated_at' => now()]);

            return [DB::table('orders')->where('id', $orderId)->first(), DB::table('payments')->where('id', $paymentId)->first()];
        });
    }

    public function request(int $businessId, int $userId, array $order): object
    {
        return DB::transaction(function () use ($businessId, $userId, $order): object {
            DB::table('businesses')->where('id', $businessId)->lockForUpdate()->first(['id']);
            $existing = DB::table('orders')->where('order_number', $order['order_number'])->first();
            if ($existing) {
                abort_unless((int) $existing->business_id === $businessId && $this->matches($existing, $userId, $order),
                    409, 'This idempotency key belongs to another purchase.');

                return $existing;
            }

            return DB::table('orders')->find($this->createOrder($businessId, $userId, $order, 'pending_payment'));
        });
    }

    private function createOrder(int $businessId, int $userId, array $order, string $status): int
    {
        $this->coupons->reserve($businessId, $order);

        return DB::table('orders')->insertGetId($order + ['public_id' => (string) Str::ulid(), 'business_id' => $businessId,
            'user_id' => $userId, 'tax_minor' => 0, 'status' => $status, 'created_at' => now(), 'updated_at' => now()]);
    }

    private function matches(object $original, int $userId, array $order): bool
    {
        return (int) $original->user_id === $userId && $original->order_type === $order['order_type']
            && (int) $original->total_minor === (int) $order['total_minor'] && $original->currency === $order['currency']
            && (int) $original->tax_minor === (int) ($order['tax_minor'] ?? 0)
            && (int) $original->discount_minor === (int) ($order['discount_minor'] ?? 0)
            && (int) $original->plan_id === (int) ($order['plan_id'] ?? 0)
            && (int) $original->coupon_id === (int) ($order['coupon_id'] ?? 0)
            && json_decode((string) ($original->line_items ?? ''), true) == json_decode((string) ($order['line_items'] ?? ''), true);
    }

    /** The address of the secure payment page. It is created once for each payment. */
    public function url(object $order, object $payment, User $user, string $purpose): string
    {
        abort_unless($order->status === 'pending' && $payment->status === 'initiated', 409, 'This checkout is closed.');
        if ($payment->provider === 'razorpay') {
            return $this->razorpayCheckout($payment, 'checkout_url', function ($current) use ($purpose) {
                $link = $this->razorpay->createLink($current, $purpose);

                return [$link['id'], $link['short_url']];
            });
        }
        abort_unless($payment->provider === 'instamojo', 409, 'Unsupported checkout provider.');
        $meta = json_decode((string) $payment->provider_payload, true) ?: [];
        if (empty($meta['checkout_url'])) {
            $remote = $this->gateway->createPaymentRequest(['amount' => number_format($order->total_minor / 100, 2, '.', ''), 'purpose' => $purpose, 'buyer_name' => $user->name, 'email' => $user->email, 'phone' => $user->mobile, 'redirect_url' => config('services.instamojo.redirect_url').'?order='.$order->public_id, 'webhook' => config('services.instamojo.webhook_url'), 'send_email' => false, 'send_sms' => false, 'allow_repeated_payments' => false]);
            $meta['checkout_url'] = $remote['longurl'];
            DB::table('payments')->where('id', $payment->id)->update(['provider_order_id' => $remote['id'], 'provider_payload' => json_encode($meta), 'updated_at' => now()]);
        }

        return $meta['checkout_url'];
    }

    public function qr(object $order, object $payment, string $purpose): array
    {
        abort_unless($payment->provider === 'razorpay' && $this->qrAvailable($payment->currency), 422, 'UPI QR is unavailable for this payment.');
        abort_unless($order->status === 'pending', 409, 'This checkout is closed.');

        $qr = $this->razorpayCheckout($payment, 'upi_qr', function ($current) use ($purpose) {
            $qr = $this->razorpay->createQr($current, $purpose);

            return [$qr['id'], $qr];
        });
        abort_if($qr['expires_at'] <= now()->timestamp, 409, 'This QR code has expired. Start a new checkout.');

        return $qr;
    }

    private function razorpayCheckout(object $payment, string $field, callable $create): mixed
    {
        return Cache::lock('razorpay:link:'.$payment->public_id, 30)->block(5, function () use ($payment, $field, $create) {
            $current = DB::table('payments')->find($payment->id);
            abort_unless($current?->status === 'initiated', 409, 'This checkout is closed.');
            $meta = json_decode($current->provider_payload, true);
            if (isset($meta[$field])) {
                return $meta[$field];
            }
            abort_if($current->provider_order_id, 409, 'This order already has another payment method. Check your orders before retrying.');

            [$id, $meta[$field]] = $create($current);
            $updated = DB::table('payments')->where('id', $current->id)->where('status', 'initiated')
                ->whereNull('provider_order_id')->update(['provider_order_id' => $id,
                    'provider_payload' => json_encode($meta), 'updated_at' => now()]);
            abort_unless($updated, 409, 'This checkout is closed.');

            return $meta[$field];
        });
    }
}
