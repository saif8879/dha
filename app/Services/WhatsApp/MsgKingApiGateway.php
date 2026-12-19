<?php

namespace App\Services\WhatsApp;

use App\Models\Business;
use App\Models\MsgKingIntegration;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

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
            throw new MsgKingException('No WhatsApp account is assigned to this business.', 422);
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
        $response = $this->reach(fn () => $this->client(true)
            ->withHeader('Idempotency-Key', $idempotencyKey)
            ->post('/messages/send', ['waba_id' => $wabaId, 'to' => $to, 'message' => $message]));

        if ($response->failed()) {
            throw $this->failure($response->status(), $response->json());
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
        $response = $this->reach(fn () => $this->client()->get($path, $query));
        if ($response->failed()) {
            throw $this->failure($response->status(), $response->json());
        }

        $json = $response->json();

        return is_array($json) ? $json : [];
    }

    private function client(bool $reply = false): PendingRequest
    {
        $key = $this->apiKey($reply);
        if (! filled($key)) {
            throw new MsgKingException('WhatsApp Broadcast is not set up for this business yet.', 422);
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
            throw new MsgKingException('This WhatsApp account is not linked to your business.', 403);
        }
    }

    /** Sends the request. When the service cannot be reached at all, says so in plain words instead of a network error. */
    private function reach(callable $request): Response
    {
        try {
            return $request();
        } catch (ConnectionException) {
            throw new MsgKingException('WhatsApp Broadcast is busy right now. Please try again in a few minutes.', 503);
        }
    }

    /** Plain words for the business owner. The service's own reply is kept short and never names the service. */
    private function failure(int $status, mixed $body): MsgKingException
    {
        $provider = is_array($body) ? data_get($body, 'message', data_get($body, 'error.message')) : null;
        [$safe, $apiStatus] = match ($status) {
            // The service refused our own key: the business can do nothing about it, so it is not their error.
            401, 403 => ['WhatsApp Broadcast could not open your WhatsApp account. Please contact support.', 502],
            404 => ['This message or report was not found.', 404],
            409 => ['This message was already sent.', 409],
            429 => ['Too many messages were sent. Please wait a few minutes and try again.', 429],
            500, 502, 503, 504 => ['WhatsApp Broadcast is busy right now. Please try again in a few minutes.', 503],
            default => ['The message could not be sent. Please try again.', 422],
        };
        $provider = is_scalar($provider) ? self::withoutServiceName((string) $provider) : '';

        return new MsgKingException($provider !== '' ? $safe.' ('.str($provider)->limit(200).')' : $safe, $apiStatus);
    }

    /** Text from the service, with its name and web address replaced, so the business owner never sees them. */
    public static function withoutServiceName(string $text): string
    {
        return trim((string) preg_replace('/\b(?:msg\s*king|message\s*king)(?:\s*cloud)?(?:\.com)?/i', 'WhatsApp service', $text));
    }
}
