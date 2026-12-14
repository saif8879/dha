<?php

namespace App\Services\Payments;

use App\Services\Billing\OrderSettlementService;
use Illuminate\Support\Facades\DB;

final class RazorpayWebhook
{
    public function __construct(
        private readonly RazorpayGateway $gateway,
        private readonly OrderSettlementService $settlement,
    ) {}

    public function handle(string $body, string $signature): void
    {
        $event = $this->gateway->verifiedEvent($body, $signature);
        $type = $event['event'];
        if (! in_array($type, ['payment_link.paid', 'payment_link.cancelled', 'payment_link.expired'], true)) {
            return;
        }

        $link = $event['payload']['payment_link']['entity'] ?? [];
        abort_unless(is_string($link['id'] ?? null) && filled($link['id'])
            && is_string($link['reference_id'] ?? null) && filled($link['reference_id']), 422, 'Missing link reference.');
        $payment = DB::table('payments')->where('provider', 'razorpay')
            ->where('provider_order_id', $link['id'])->where('public_id', $link['reference_id'])->first();
        abort_unless($payment, 404, 'Payment link not found.');

        $status = substr($type, strlen('payment_link.'));
        abort_unless(($link['status'] ?? null) === $status, 422, 'Payment link status mismatch.');
        if ($status !== 'paid') {
            DB::transaction(function () use ($payment, $status) {
                $changed = DB::table('payments')->where('id', $payment->id)->where('status', 'initiated')
                    ->update(['status' => 'cancelled', 'failed_at' => now(), 'failure_reason' => 'Razorpay link '.$status, 'updated_at' => now()]);
                if ($changed) {
                    DB::table('orders')->where('id', $payment->order_id)->where('status', 'pending')
                        ->update(['status' => $status, 'updated_at' => now()]);
                }
            });

            return;
        }

        $charge = $event['payload']['payment']['entity'] ?? [];
        $amount = (int) $payment->amount_minor;
        abort_unless(($charge['status'] ?? null) === 'captured' && ($charge['captured'] ?? null) === true
            && is_string($charge['id'] ?? null) && preg_match('/^pay_[a-zA-Z0-9]+$/D', $charge['id'])
            && is_string($link['order_id'] ?? null) && filled($link['order_id'])
            && $link['order_id'] === ($charge['order_id'] ?? null)
            && ($charge['amount_refunded'] ?? 0) === 0
            && ($link['amount'] ?? null) === $amount && ($link['amount_paid'] ?? null) === $amount
            && ($charge['amount'] ?? null) === $amount && $amount > 0
            && ($link['currency'] ?? null) === $payment->currency && ($charge['currency'] ?? null) === $payment->currency,
            422, 'Razorpay payment details do not match this order.');

        // Retain identifiers and amounts only. A raw event includes the customer's contact and payment details.
        $this->settlement->settleGatewayPayment((int) $payment->id, [
            'payment_id' => $charge['id'], 'link_id' => $link['id'], 'order_id' => $charge['order_id'],
            'amount_minor' => $amount, 'currency' => $payment->currency, 'event' => $type,
        ]);
    }
}
