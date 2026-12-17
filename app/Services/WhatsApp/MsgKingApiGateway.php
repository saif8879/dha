<?php

namespace App\Services\WhatsApp;

use App\Models\Business;
use App\Models\MsgKingIntegration;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MsgKingApiGateway
{
    /**
     * WhatsApp Broadcast can be used by this business: the server has the service key and a WhatsApp
     * account is assigned to the business. The menu uses this to hide the page until it is set up.
     * The answer is kept for the rest of the request, so calling it on every page costs one lookup.
     */
    public static function readyFor(?int $businessId): bool
    {
        if (! $businessId) {
            return false;
        }
        $key = 'whatsapp_broadcast_ready_'.$businessId;
        $attributes = request()->attributes;
        if (! $attributes->has($key)) {
            $attributes->set($key, app(self::class)->configured($businessId));
        }

        return (bool) $attributes->get($key);
    }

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
            throw new RuntimeException('WhatsApp Broadcast is not set up for this business yet.');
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
            throw new RuntimeException('This WhatsApp account is not linked to your business.');
        }
    }

    /** Plain words for the business owner. The service's own reply is kept short and never names the service. */
    private function errorMessage(int $status, mixed $body): string
    {
        $provider = is_array($body) ? data_get($body, 'message', data_get($body, 'error.message')) : null;
        $safe = match ($status) {
            401, 403 => 'WhatsApp Broadcast could not open your WhatsApp account. Please contact support.',
            404 => 'This message or report was not found.',
            409 => 'This message was already sent.',
            429 => 'Too many messages were sent. Please wait a few minutes and try again.',
            502, 503 => 'WhatsApp Broadcast is busy right now. Please try again in a few minutes.',
            default => 'The message could not be sent. Please try again.',
        };
        $provider = $provider ? trim((string) preg_replace('/\b(msg\s*king|message\s*king)\b/i', 'WhatsApp service', (string) $provider)) : null;

        return $provider ? $safe.' ('.str($provider)->limit(200).')' : $safe;
    }
}
