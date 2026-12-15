<?php

namespace App\Services\Google;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

final class GoogleClient
{
    public function token(string $flow, #[\SensitiveParameter] string $encrypted): string
    {
        try {
            $grant = json_decode(Crypt::decryptString($encrypted), true);
            $client = config("google.$flow");
            $response = Http::asForm()->acceptJson()->withoutRedirecting()->timeout(12)
                ->post('https://oauth2.googleapis.com/token', [
                    'client_id' => $client['client_id'], 'client_secret' => $client['client_secret'],
                    'grant_type' => 'refresh_token', 'refresh_token' => $grant['refresh_token'] ?? '',
                ]);
        } catch (ConnectionException|DecryptException) {
            throw new GoogleFailure('Google authorization is unavailable. Retry or reconnect this account.');
        }
        if (! $response->successful() || ! is_string($response->json('access_token')) || blank($response->json('access_token'))) {
            throw new GoogleFailure('Could not refresh Google access. Reconnect this account.');
        }

        return $response->json('access_token');
    }

    public function request(#[\SensitiveParameter] string $token, string $url, ?array $body = null, array $headers = []): array
    {
        try {
            $http = Http::withToken($token)->withHeaders($headers)->acceptJson()->withoutRedirecting()->timeout(20);
            $response = $body === null ? $http->get($url) : $http->post($url, $body);
        } catch (ConnectionException) {
            throw new GoogleFailure('Google did not respond. Check the result before retrying.');
        }
        if (! $response->successful() || ! is_array($response->json())) {
            throw new GoogleFailure(match ($response->status()) {
                401, 403 => 'Access denied. Check Google permissions, API access and the selected account.',
                404 => 'Google could not find this resource. Check the account and ID.',
                409 => 'This booking already exists. Check Google Calendar.',
                429 => 'Google quota reached. Try again later.',
                400 => 'Google rejected the request. Check the selected account, range or settings.',
                default => 'Google could not complete this request. Try again later.',
            });
        }

        return $response->json();
    }
}
