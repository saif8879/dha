<?php

namespace App\Services\Billing;

use App\Models\User;
use App\Services\Payments\InstamojoGateway;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Starts an online payment for an order. Shared by the app and the website so both give the same checkout. */
final class CheckoutService
{
    public function __construct(private readonly InstamojoGateway $gateway) {}

    public function available(): bool
    {
        return (bool) config('services.instamojo.enabled');
    }

    /** @param array<string, mixed> $order @param array<string, mixed> $meta @return array{0: object, 1: object} */
    public function open(int $businessId, int $userId, string $key, array $order, array $meta): array
    {
        return DB::transaction(function () use ($businessId, $userId, $key, $order, $meta): array {
            $existing = DB::table('payments')->where('business_id', $businessId)->where('provider_payload->idempotency_key', $key)->first();
            if ($existing) {
                return [DB::table('orders')->where('id', $existing->order_id)->first(), $existing];
            }
            $orderId = DB::table('orders')->insertGetId($order + ['public_id' => (string) Str::ulid(), 'business_id' => $businessId, 'user_id' => $userId, 'tax_minor' => 0, 'status' => 'pending', 'created_at' => now(), 'updated_at' => now()]);
            $paymentId = DB::table('payments')->insertGetId(['public_id' => (string) Str::ulid(), 'business_id' => $businessId, 'order_id' => $orderId, 'provider' => 'instamojo', 'amount_minor' => $order['total_minor'], 'currency' => $order['currency'], 'status' => 'initiated', 'provider_payload' => json_encode($meta + ['idempotency_key' => $key]), 'created_at' => now(), 'updated_at' => now()]);

            return [DB::table('orders')->where('id', $orderId)->first(), DB::table('payments')->where('id', $paymentId)->first()];
        });
    }

    /** The address of the secure payment page. It is created once for each payment. */
    public function url(object $order, object $payment, User $user, string $purpose): string
    {
        $meta = json_decode((string) $payment->provider_payload, true) ?: [];
        if (empty($meta['checkout_url'])) {
            $remote = $this->gateway->createPaymentRequest(['amount' => number_format($order->total_minor / 100, 2, '.', ''), 'purpose' => $purpose, 'buyer_name' => $user->name, 'email' => $user->email, 'phone' => $user->mobile, 'redirect_url' => config('services.instamojo.redirect_url').'?order='.$order->public_id, 'webhook' => config('services.instamojo.webhook_url'), 'send_email' => false, 'send_sms' => false, 'allow_repeated_payments' => false]);
            $meta['checkout_url'] = $remote['longurl'];
            DB::table('payments')->where('id', $payment->id)->update(['provider_order_id' => $remote['id'], 'provider_payload' => json_encode($meta), 'updated_at' => now()]);
        }

        return $meta['checkout_url'];
    }
}
