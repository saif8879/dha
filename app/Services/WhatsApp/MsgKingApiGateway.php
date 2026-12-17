<?php

namespace App\Services\WhatsApp;

use App\Models\Business;
use App\Models\MsgKingIntegration;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MsgKingApiGateway
{
    public function configured(int $businessId, bool $reply = false): bool
    {
        return filled($this->apiKey($reply)) && $this->allowedWabas($businessId) !== [];
    }

    public function wabas(int $businessId): array
    {
        if ($this->allowedWabas($businessId) === []) {
            throw new RuntimeException('No WhatsApp account is assigned to this business.');
        }

        return $this->get($businessId, '/wabas');
    }

    public function chats(int $businessId, string $wabaId, int $limit = 50, int $offset = 0): array
    {
        return $this->get($businessId, '/chats', ['waba_id' => $wabaId, 'limit' => min(100, $limit), 'offset' => max(0, $offset)]);
    }

    public function messages(int $businessId, string $wabaId, string $phoneNumber, int $limit = 50): array
    {
        return $this->get($businessId, '/messages', ['waba_id' => $wabaId, 'phone_number' => $phoneNumber, 'limit' => min(100, $limit)]);
    }

    public function campaigns(int $businessId, string $wabaId, int $limit = 50): array
    {
        return $this->get($businessId, '/campaigns', ['waba_id' => $wabaId, 'limit' => min(100, $limit)]);
    }

    public function sendMessage(int $businessId, string $wabaId, string $to, string $message, string $idempotencyKey): array
    {
        $this->assertAllowedWaba($businessId, $wabaId);
        $response = $this->client(true)
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->post('/messages/send', ['waba_id' => $wabaId, 'to' => $to, 'message' => $message]);

        if ($response->failed()) {
            throw new RuntimeException($this->errorMessage($response->status(), $response->json()));
        }

        return (array) ($response->json() ?? []);
    }

    public function allowedWabas(int $businessId): array
    {
        $allowed = array_values(array_filter(array_map('strval', (array) config('services.msgking.allowed_waba_ids', []))));
        if ($allowed === []) {
            return [];
        }

        // One server key must never grant every tenant access to the same inbox.
        if (filled(config('services.msgking.business_public_id'))) {
            return $this->environmentBusinessId() === $businessId ? $allowed : [];
        }

        $integration = MsgKingIntegration::where('business_id', $businessId)->where('status', 'active')->first();

        return array_values(array_intersect($allowed, $integration?->allowed_waba_ids ?? []));
    }

    public function environmentBusinessId(): ?int
    {
        $publicId = config('services.msgking.business_public_id');

        return filled($publicId) ? Business::where('public_id', $publicId)->where('status', 'active')->value('id') : null;
    }

    private function get(int $businessId, string $path, array $query = []): array
    {
        if (isset($query['waba_id'])) {
            $this->assertAllowedWaba($businessId, (string) $query['waba_id']);
        }
        $response = $this->client()->get($path, $query);
        if ($response->failed()) {
            throw new RuntimeException($this->errorMessage($response->status(), $response->json()));
        }

        $json = $response->json();

        return is_array($json) ? $json : [];
    }

    private function client(bool $reply = false): PendingRequest
    {
        $key = $this->apiKey($reply);
        if (! filled($key)) {
            throw new RuntimeException('MsgKing API credentials are not configured for this business.');
        }

        return Http::baseUrl(rtrim((string) config('services.msgking.base_url'), '/'))
            ->acceptJson()
            ->asJson()
            ->withToken($key)
            ->timeout((int) config('services.msgking.timeout', 30))
            ->retry(2, 250, throw: false);
    }

    private function apiKey(bool $reply): ?string
    {
        return config($reply ? 'services.msgking.reply_key' : 'services.msgking.read_key')
            ?: config('services.msgking.access_key');
    }

    private function assertAllowedWaba(int $businessId, string $wabaId): void
    {
        $allowed = $this->allowedWabas($businessId);
        if ($allowed === [] || ! in_array($wabaId, $allowed, true)) {
            throw new RuntimeException('The selected WABA is not assigned to this business.');
        }
    }

    private function errorMessage(int $status, mixed $body): string
    {
        $provider = is_array($body) ? data_get($body, 'message', data_get($body, 'error.message')) : null;
        $safe = match ($status) {
            401 => 'MsgKing rejected the API key.',
            403 => 'MsgKing scope or WABA access is missing.',
            404 => 'MsgKing resource was not found.',
            409 => 'MsgKing rejected a conflicting idempotency request.',
            429 => 'MsgKing rate limit or monthly quota was reached.',
            502, 503 => 'MsgKing is temporarily unavailable.',
            default => 'MsgKing request failed.',
        };

        return $provider ? $safe.' '.str($provider)->limit(240) : $safe;
    }
}
