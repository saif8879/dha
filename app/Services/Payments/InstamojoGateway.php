<?php

namespace App\Services\Payments;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;

final class InstamojoGateway
{
    private function client(bool $v2): PendingRequest
    {
        if ($v2) {
            return Http::asForm()->acceptJson()->timeout(30)->withToken($this->accessToken());
        }

        $key = (string) config('services.instamojo.api_key');
        $token = (string) config('services.instamojo.auth_token');
        if ($key === '' || $token === '') throw new RuntimeException('Instamojo is not configured.');
        return Http::asForm()->acceptJson()->timeout(30)->withHeaders(['X-Api-Key' => $key, 'X-Auth-Token' => $token]);
    }

    public function createPaymentRequest(array $payload): array
    {
        if ($this->usesV2()) {
            try {
                return $this->sendPaymentRequest($payload, true);
            } catch (RequestException $error) {
                if (! $this->canFallbackToV1($error)) {
                    throw $error;
                }

                Log::warning('Instamojo v2 payment requests are unavailable; retrying with configured v1 credentials.', [
                    'status' => $error->response->status(),
                ]);
            }
        }

        return $this->sendPaymentRequest($payload, false);
    }

    private function sendPaymentRequest(array $payload, bool $v2): array
    {
        $baseUrl = $v2
            ? (string) config('services.instamojo.base_url')
            : (string) config('services.instamojo.legacy_base_url', 'https://www.instamojo.com/api/1.1');
        $path = $v2 ? '/payment_requests/' : '/payment-requests/';
        $response = $this->client($v2)->post(rtrim($baseUrl, '/').$path, $payload)->throw();
        $result = $response->json('payment_request') ?? $response->json();
        if (! is_array($result) || empty($result['id']) || empty($result['longurl'])) throw new RuntimeException('Instamojo did not return a checkout URL.');
        return $result;
    }

    private function usesV2(): bool
    {
        $version = strtolower(trim((string) config('services.instamojo.api_version', 'auto')));
        if ($version === 'v1') {
            return false;
        }
        if ($version === 'v2') {
            return true;
        }

        return filled(config('services.instamojo.client_id')) && filled(config('services.instamojo.client_secret'));
    }

    private function canFallbackToV1(RequestException $error): bool
    {
        if (! filled(config('services.instamojo.api_key')) || ! filled(config('services.instamojo.auth_token'))) {
            return false;
        }

        $body = strtolower($error->response->body());

        return $error->response->status() === 403
            && str_contains($body, 'payment requests are not enabled');
    }

    private function accessToken(): string
    {
        $clientId = (string) config('services.instamojo.client_id');
        $clientSecret = (string) config('services.instamojo.client_secret');
        if ($clientId === '' || $clientSecret === '') throw new RuntimeException('Instamojo v2 credentials are not configured.');

        $cacheKey = 'instamojo:v2:token:'.hash('sha256', $clientId);

        return Cache::remember($cacheKey, now()->addMinutes(570), function () use ($clientId, $clientSecret): string {
            $response = Http::asForm()->acceptJson()->timeout(30)->post(
                (string) config('services.instamojo.auth_url'),
                ['grant_type' => 'client_credentials', 'client_id' => $clientId, 'client_secret' => $clientSecret],
            )->throw();
            $token = (string) $response->json('access_token');
            if ($token === '') throw new RuntimeException('Instamojo did not return an access token.');

            return $token;
        });
    }

    public function validWebhook(array $payload): bool
    {
        $provided = (string) ($payload['mac'] ?? '');
        $salt = (string) config('services.instamojo.private_salt');
        unset($payload['mac']);
        uksort($payload, 'strcasecmp');
        return $provided !== '' && $salt !== '' && hash_equals(hash_hmac('sha1', implode('|', array_values($payload)), $salt), $provided);
    }
}
