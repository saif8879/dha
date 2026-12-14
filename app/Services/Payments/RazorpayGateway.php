<?php

namespace App\Services\Payments;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

final class RazorpayGateway
{
    public function configured(): bool
    {
        return filled(config('services.razorpay.key_id'))
            && filled(config('services.razorpay.key_secret'))
            && filled(config('services.razorpay.webhook_secret'))
            && rtrim((string) config('services.razorpay.base_url'), '/') === 'https://api.razorpay.com';
    }

    /** @return array{id: string, short_url: string} */
    public function createLink(object $payment, string $purpose): array
    {
        $link = $this->post('', [
            'amount' => (int) $payment->amount_minor,
            'currency' => $payment->currency,
            'reference_id' => $payment->public_id,
            'description' => Str::limit($purpose, 180, ''),
            'accept_partial' => false,
            'expire_by' => now()->addHours(max(1, min(24 * 180, (int) config('billing.gateway_order_expiry_hours'))))->timestamp,
            'notify' => ['sms' => false, 'email' => false],
            'reminder_enable' => false,
            'callback_url' => rtrim(config('app.url'), '/').'/payments/razorpay/callback',
            'callback_method' => 'get',
        ]);

        abort_unless(is_string($link['id'] ?? null) && preg_match('/^plink_[a-zA-Z0-9]+$/D', $link['id'])
            && ($link['reference_id'] ?? null) === $payment->public_id
            && ($link['amount'] ?? null) === (int) $payment->amount_minor
            && ($link['currency'] ?? null) === $payment->currency
            && ($link['status'] ?? null) === 'created'
            && is_string($link['short_url'] ?? null) && filter_var($link['short_url'], FILTER_VALIDATE_URL)
            && parse_url($link['short_url'], PHP_URL_SCHEME) === 'https', 502, 'Invalid Razorpay checkout response.');

        return ['id' => $link['id'], 'short_url' => $link['short_url']];
    }

    public function cancelLink(string $id): void
    {
        $link = $this->post('/'.rawurlencode($id).'/cancel', []);
        abort_unless(($link['id'] ?? null) === $id && ($link['status'] ?? null) === 'cancelled',
            409, 'Check the payment status before cancelling this order.');
    }

    private function post(string $path, array $data): array
    {
        abort_unless($this->configured(), 503, 'Razorpay is unavailable.');
        try {
            $response = Http::withBasicAuth(config('services.razorpay.key_id'), config('services.razorpay.key_secret'))
                ->acceptJson()->withoutRedirecting()->connectTimeout(5)->timeout(15)
                ->post(rtrim(config('services.razorpay.base_url'), '/').'/v1/payment_links'.$path, $data);
        } catch (ConnectionException) {
            abort(503, 'Razorpay could not be reached. Please check your orders before retrying.');
        }
        if (! $response->successful() || ! is_array($response->json())) {
            logger()->warning('Razorpay payment link request failed', ['status' => $response->status()]);
            abort(502, 'Razorpay could not complete the request. Please check your orders.');
        }

        return $response->json();
    }

    public function verifiedEvent(string $body, string $signature): array
    {
        $secret = (string) config('services.razorpay.webhook_secret');
        abort_unless(filled($secret) && hash_equals(hash_hmac('sha256', $body, $secret), $signature),
            401, 'Invalid webhook signature.');
        $event = json_decode($body, true);
        abort_unless(is_string($event['event'] ?? null), 422, 'Invalid Razorpay event.');

        return $event;
    }
}
