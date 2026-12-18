<?php

namespace App\Services\Payments;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

final class RazorpayGateway
{
    private const LINKS = 'https://api.razorpay.com/v1/payment_links';
    private const QR_CODES = 'https://api.razorpay.com/v1/payments/qr_codes';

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
        $link = $this->post(self::LINKS, [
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

    public function createQr(object $payment, string $purpose): array
    {
        abort_unless($this->configured() && $payment->currency === 'INR', 422, 'UPI QR requires an INR payment.');
        $expires = now()->addMinutes(15)->timestamp;
        $qr = $this->post(self::QR_CODES, [
            'type' => 'upi_qr', 'usage' => 'single_use', 'fixed_amount' => true,
            'payment_amount' => (int) $payment->amount_minor, 'close_by' => $expires,
            'name' => 'Dhanode', 'description' => Str::limit($purpose, 180, ''),
            'notes' => ['payment_reference' => $payment->public_id],
        ]);
        $imageUrl = $qr['image_url'] ?? null;
        if (is_string($imageUrl) && str_starts_with($imageUrl, 'http://rzp.io/')) {
            $imageUrl = 'https://'.substr($imageUrl, strlen('http://'));
        }
        $closeBy = $qr['close_by'] ?? null;
        abort_unless(is_string($qr['id'] ?? null) && preg_match('/^qr_[a-zA-Z0-9]+$/D', $qr['id'])
            && ($qr['status'] ?? null) === 'active' && ($qr['type'] ?? null) === 'upi_qr'
            && ($qr['usage'] ?? null) === 'single_use' && ($qr['fixed_amount'] ?? null) === true
            && ($qr['payment_amount'] ?? null) === (int) $payment->amount_minor
            && is_int($closeBy) && $closeBy > now()->timestamp && $closeBy <= now()->addHours(2)->timestamp
            && is_string($imageUrl) && $this->validImageUrl($imageUrl),
            502, 'Invalid Razorpay QR response.');

        return ['id' => $qr['id'], 'image_url' => $imageUrl, 'expires_at' => $closeBy];
    }

    public function qrImage(string $url): array
    {
        abort_unless($this->validImageUrl($url), 502, 'Invalid Razorpay QR image address.');
        try {
            $response = Http::withOptions(['allow_redirects' => [
                'max' => 3, 'protocols' => ['https'],
                'on_redirect' => function ($request, $response, $uri): void {
                    abort_unless($this->validImageUrl((string) $uri), 502, 'Invalid Razorpay QR image address.');
                },
            ]])->connectTimeout(3)->timeout(8)->withHeaders(['Accept' => 'image/png,image/jpeg'])->get($url);
        } catch (ConnectionException) {
            abort(503, 'The QR image could not be loaded. Please try again.');
        }
        $body = $response->body();
        $mime = strlen($body) <= 1000000 ? (@getimagesizefromstring($body)['mime'] ?? null) : null;
        abort_unless($response->successful() && in_array($mime, ['image/png', 'image/jpeg'], true), 502, 'Invalid Razorpay QR image.');

        return [$body, $mime];
    }

    private function validImageUrl(string $url): bool
    {
        $parts = parse_url($url);
        $host = $parts['host'] ?? '';

        return ($parts['scheme'] ?? null) === 'https' && ! isset($parts['user']) && ! isset($parts['pass'])
            && ($parts['port'] ?? 443) === 443
            && (in_array($host, ['rzp.io', 'rzp.in', 'razorpay.com'], true)
                || str_ends_with($host, '.razorpay.com')
                || preg_match('/^(?:razorpay|rzp)[a-z0-9-]*\.s3(?:[.-][a-z0-9-]+)*\.amazonaws\.com$/D', $host));
    }

    public function cancelCheckout(string $id): void
    {
        $isQr = str_starts_with($id, 'qr_');
        $endpoint = $isQr ? self::QR_CODES : self::LINKS;
        $result = $this->post($endpoint.'/'.rawurlencode($id).($isQr ? '/close' : '/cancel'), []);
        if ($isQr) {
            abort_unless(($result['id'] ?? null) === $id && ($result['status'] ?? null) === 'closed'
                && ($result['payments_count_received'] ?? null) === 0, 409, 'Check the payment status before cancelling this order.');

            return;
        }
        abort_unless(($result['id'] ?? null) === $id && ($result['status'] ?? null) === 'cancelled',
            409, 'Check the payment status before cancelling this order.');
    }

    private function post(string $url, array $data): array
    {
        try {
            $response = $this->client()->post($url, $data);
        } catch (ConnectionException) {
            abort(503, 'Razorpay could not be reached. Please check your orders before retrying.');
        }
        if (! $response->successful() || ! is_array($response->json())) {
            logger()->warning('Razorpay checkout request failed', ['status' => $response->status()]);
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
