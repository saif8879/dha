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
        if (in_array($type, ['qr_code.credited', 'qr_code.closed'], true)) {
            $this->handleQr($type, $event['payload'] ?? []);

            return;
        }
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
            $this->closePending($payment, $status, 'Razorpay link '.$status);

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

    private function handleQr(string $type, array $payload): void
    {
        $qr = $payload['qr_code']['entity'] ?? [];
        abort_unless(is_string($qr['id'] ?? null) && preg_match('/^qr_[a-zA-Z0-9]+$/D', $qr['id']), 422, 'Missing QR reference.');
        $payment = DB::table('payments')->where('provider', 'razorpay')->where('provider_order_id', $qr['id'])->first();
        abort_unless($payment, 404, 'Payment QR not found.');
        if ($type === 'qr_code.closed') {
            // A single-use code also closes after a successful payment. Its capture event settles the order.
            if (($qr['status'] ?? null) === 'closed' && ($qr['payments_count_received'] ?? null) === 0 && ($qr['close_reason'] ?? null) !== 'paid') {
                $status = ($qr['close_by'] ?? PHP_INT_MAX) <= now()->timestamp ? 'expired' : 'cancelled';
                $this->closePending($payment, $status, 'Razorpay QR '.$status);
            }

            return;
        }

        $charge = $payload['payment']['entity'] ?? [];
        $amount = (int) $payment->amount_minor;
        abort_unless($payment->currency === 'INR' && ($charge['currency'] ?? null) === 'INR'
            && $amount > 0 && ($qr['payment_amount'] ?? null) === $amount && ($charge['amount'] ?? null) === $amount
            && ($qr['type'] ?? null) === 'upi_qr' && ($charge['method'] ?? null) === 'upi'
            && ($charge['status'] ?? null) === 'captured' && ($charge['captured'] ?? null) === true
            && ($charge['amount_refunded'] ?? 0) === 0
            && is_string($charge['id'] ?? null) && preg_match('/^pay_[a-zA-Z0-9]+$/D', $charge['id']),
            422, 'Razorpay QR payment details do not match this order.');

        $this->settlement->settleGatewayPayment((int) $payment->id, [
            'payment_id' => $charge['id'], 'qr_id' => $qr['id'],
            'amount_minor' => $amount, 'currency' => $payment->currency, 'event' => $type,
        ]);
    }

    private function closePending(object $payment, string $status, string $reason): void
    {
        DB::transaction(function () use ($payment, $status, $reason) {
            $changed = DB::table('payments')->where('id', $payment->id)->where('status', 'initiated')
                ->update(['status' => 'cancelled', 'failed_at' => now(), 'failure_reason' => $reason, 'updated_at' => now()]);
            if ($changed) {
                DB::table('orders')->where('id', $payment->order_id)->where('status', 'pending')
                    ->update(['status' => $status, 'updated_at' => now()]);
            }
        });
    }

    /**
     * The customer is back from the Razorpay page. With a valid Razorpay signature, the payment is read from
     * Razorpay and settled at once (the same checks as the webhook), so the credits are there without waiting
     * for the webhook. Settling twice is impossible: the second call finds the payment already paid.
     *
     * @param array<string, mixed> $query
     * @return object|null the payment row, or null when the return is not a signed Razorpay return
     */
    public function handleReturn(array $query): ?object
    {
        if (! $this->gateway->validCallback($query)) {
            return null;
        }
        $payment = DB::table('payments')->where('provider', 'razorpay')->where('provider_order_id', $query['razorpay_payment_link_id'])
            ->where('public_id', $query['razorpay_payment_link_reference_id'])->first();
        if (! $payment || $payment->status === 'paid' || $query['razorpay_payment_link_status'] !== 'paid') {
            return $payment;
        }
        $charge = $this->gateway->payment($query['razorpay_payment_id']);
        $amount = (int) $payment->amount_minor;
        abort_unless(($charge['id'] ?? null) === $query['razorpay_payment_id']
            && ($charge['status'] ?? null) === 'captured' && ($charge['captured'] ?? null) === true
            && is_string($charge['order_id'] ?? null) && filled($charge['order_id'])
            && ($charge['amount_refunded'] ?? 0) === 0 && ($charge['amount'] ?? null) === $amount && $amount > 0
            && ($charge['currency'] ?? null) === $payment->currency, 422, 'Razorpay payment details do not match this order.');
        $this->settlement->settleGatewayPayment((int) $payment->id, [
            'payment_id' => $charge['id'], 'link_id' => $query['razorpay_payment_link_id'], 'order_id' => $charge['order_id'],
            'amount_minor' => $amount, 'currency' => $payment->currency, 'event' => 'payment_link.return',
        ]);

        return DB::table('payments')->where('id', $payment->id)->first();
    }
}
