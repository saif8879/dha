<?php

namespace App\Services\Voice;

use Illuminate\Support\Facades\Http;
use RuntimeException;

class ObdGateway
{
    public function readiness(): array
    {
        return [
            'key_configured' => filled(config('obd.key')),
            'username_configured' => filled(config('obd.username')),
            'push_url_confirmed' => filled(config('obd.push_url')),
            'webhook_configured' => filled(config('obd.webhook_secret')),
        ];
    }

    public function ready(): bool
    {
        return ! in_array(false, $this->readiness(), true);
    }

    public function create(array $payload): array
    {
        return $this->send((string) config('obd.create_url'), $payload);
    }

    public function push(string $campaignId, array $numbers): array
    {
        if (count($numbers) < 1 || count($numbers) > 500) {
            throw new RuntimeException('Each provider submission must contain 1 to 500 numbers.');
        }

        return $this->send((string) config('obd.push_url'), [
            'campaign_id' => $campaignId, 'numbers' => implode(',', $numbers),
        ]);
    }

    private function send(string $url, array $payload): array
    {
        if (! $this->ready() || parse_url($url, PHP_URL_SCHEME) !== 'https'
            || parse_url($url, PHP_URL_HOST) !== 'v.hspsms.com') {
            throw new RuntimeException('Voice calling setup is incomplete. Contact your administrator.');
        }
        // No automatic retries: the provider does not document idempotency for paid calls.
        $response = Http::acceptJson()->asJson()->withHeaders(['api-key' => config('obd.key')])
            ->withoutRedirecting()->connectTimeout(10)->timeout(config('obd.timeout', 45))
            ->post($url, ['username' => config('obd.username')] + $payload);
        $body = $response->json();
        if (! $response->successful() || ! is_array($body)
            || (int) ($body['code'] ?? 0) !== 200 || ($body['status'] ?? '') !== 'success') {
            throw new RuntimeException('The voice provider did not confirm this request. Check with support before submitting again.');
        }

        return $body;
    }
}
