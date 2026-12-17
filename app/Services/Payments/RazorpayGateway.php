<?php

namespace App\Services\Payments;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

final class RazorpayGateway
{
    private const LINKS = 'https://api.razorpay.com/v1/payment_links';

    public function mode(): ?string
    {
        $key = (string) config('services.razorpay.key_id');

        return preg_match('/^rzp_(test|live)_[a-zA-Z0-9]+$/D', $key, $matches) ? $matches[1] : null;
    }

    public function configured(): bool
    {
        return $this->apiConfigured() && $this->hasWebhookSecret();
    }

    public function apiConfigured(): bool
    {
        return $this->mode() !== null
            && filled(config('services.razorpay.key_secret'))
            && rtrim((string) config('services.razorpay.base_url'), '/') === 'https://api.razorpay.com';
    }

    public function hasWebhookSecret(): bool
    {
        return filled(config('services.razorpay.webhook_secret'))
            && config('services.razorpay.key_secret') !== config('services.razorpay.webhook_secret');
    }

    private function client(): PendingRequest
    {
        abort_unless($this->apiConfigured(), 503, 'Razorpay is unavailable.');

        $request = Http::withBasicAuth(config('services.razorpay.key_id'), config('services.razorpay.key_secret'))
            ->acceptJson()->withoutRedirecting()->connectTimeout(5)->timeout(15);
        if (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA')) {
            $request->withOptions(['curl' => [CURLOPT_SSL_OPTIONS => CURLSSLOPT_NATIVE_CA]]);
        }

        return $request;
    }

    /** Return a safe diagnostic without exposing a raw response or payment details. */
    public function accessError(): ?string
    {
        try {
            $response = $this->client()->get(self::LINKS, ['count' => 1]);
        } catch (ConnectionException) {
            return 'Could not reach the Razorpay API.';
        }

        if ($response->successful() && is_array($response->json('payment_links'))) {
            return null;
        }
        if (in_array($response->status(), [401, 403], true)
            || strtolower((string) $response->json('error.description')) === 'access denied') {
            return 'Razorpay denied Payment Links access (HTTP '.$response->status().'). Check the account and API keys.';
        }

        return 'Could not verify Payment Links access (HTTP '.$response->status().').';
    }

    /** @return array{id: string, short_url: string} */
    public function createLink(object $payment, string $purpose): array
    {
        abort_unless($this->configured(), 503, 'Razorpay is unavailable.');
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
        try {
            $response = $this->client()->post(self::LINKS.$path, $data);
        } catch (ConnectionException) {
            abort(503, 'Razorpay could not be reached. Please check your orders before retrying.');
        }
        if (! $response->successful() || ! is_array($response->json())) {
            logger()->warning('Razorpay payment link request failed', ['status' => $response->status()]);
            abort(502, 'Razorpay could not complete the request. Please check your orders.');
        }

        return $response->json();
    }

    /**
     * The customer came back from the payment page. Razorpay signs the link id, reference, status and payment id
     * with the API key secret, so only a real return from Razorpay passes.
     *
     * @param array<string, mixed> $query
     */
    public function validCallback(array $query): bool
    {
        $parts = ['razorpay_payment_link_id', 'razorpay_payment_link_reference_id', 'razorpay_payment_link_status', 'razorpay_payment_id'];
        foreach ([...$parts, 'razorpay_signature'] as $key) {
            if (! is_string($query[$key] ?? null) || $query[$key] === '') {
                return false;
            }
        }
        $secret = (string) config('services.razorpay.key_secret');
        if ($secret === '') {
            return false;
        }
        $signed = implode('|', array_map(fn (string $key) => $query[$key], $parts));

        return hash_equals(hash_hmac('sha256', $signed, $secret), $query['razorpay_signature']);
    }

    /** One payment, read from Razorpay itself, so its amount and state are never taken from the browser. */
    public function payment(string $paymentId): array
    {
        abort_unless(preg_match('/^pay_[a-zA-Z0-9]+$/D', $paymentId) === 1, 422, 'Invalid Razorpay payment.');
        try {
            $response = $this->client()->get('https://api.razorpay.com/v1/payments/'.$paymentId);
        } catch (ConnectionException) {
            abort(503, 'Razorpay could not be reached.');
        }
        abort_unless($response->successful() && is_array($response->json()), 502, 'Razorpay could not return the payment.');

        return $response->json();
    }

    public function verifiedEvent(string $body, string $signature): array
    {
        $secret = (string) config('services.razorpay.webhook_secret');
        abort_unless($this->hasWebhookSecret()
            && hash_equals(hash_hmac('sha256', $body, $secret), $signature),
            401, 'Invalid webhook signature.');
        $event = json_decode($body, true);
        abort_unless(is_string($event['event'] ?? null), 422, 'Invalid Razorpay event.');

        return $event;
    }
}
