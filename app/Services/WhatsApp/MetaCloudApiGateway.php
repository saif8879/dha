<?php

namespace App\Services\WhatsApp;

use App\Models\WhatsappAccount;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * The official WhatsApp Business Platform (Meta Cloud API). One business token per linked WhatsApp
 * Business Account, obtained through Embedded Signup and kept encrypted on the whatsapp_accounts row.
 */
class MetaCloudApiGateway
{
    public const PROVIDER = 'meta';

    public static function configured(): bool
    {
        return filled(config('services.whatsapp_cloud.app_id'))
            && filled(config('services.whatsapp_cloud.app_secret'))
            && filled(config('services.whatsapp_cloud.config_id'));
    }

    /** Turns the code from Embedded Signup into the business token that owns the WhatsApp Business Account. */
    public function exchangeCode(string $code): string
    {
        $response = $this->client()->get('/oauth/access_token', [
            'client_id' => config('services.whatsapp_cloud.app_id'),
            'client_secret' => config('services.whatsapp_cloud.app_secret'),
            'code' => $code,
        ]);
        $token = (string) data_get($this->json($response), 'access_token');
        if ($token === '') {
            throw new RuntimeException('Meta did not return an access token for this WhatsApp sign-up.');
        }

        return $token;
    }

    public function phoneNumber(string $phoneNumberId, string $token): array
    {
        return $this->json($this->client($token)->get('/'.rawurlencode($phoneNumberId), [
            'fields' => 'display_phone_number,verified_name,quality_rating,code_verification_status,name_status,messaging_limit_tier,platform_type',
        ]));
    }

    public function businessAccount(string $wabaId, string $token): array
    {
        return $this->json($this->client($token)->get('/'.rawurlencode($wabaId), [
            'fields' => 'name,account_review_status,owner_business_info',
        ]));
    }

    /** Meta business verification ("KYC") of the business that owns the WABA. Null when the token may not read it. */
    public function businessVerificationStatus(string $businessId, string $token): ?string
    {
        $response = $this->client($token)->get('/'.rawurlencode($businessId), ['fields' => 'verification_status']);
        if (! $response->successful()) {
            return null;
        }
        $status = data_get($response->json(), 'verification_status');

        return is_string($status) && $status !== '' ? strtolower($status) : null;
    }

    /** Webhooks for the WABA go to this app. */
    public function subscribeApp(string $wabaId, string $token): void
    {
        $this->json($this->client($token)->post('/'.rawurlencode($wabaId).'/subscribed_apps'));
    }

    /** Registers the number for Cloud API messaging. Needed once; fails harmlessly when it is already registered. */
    public function registerPhone(string $phoneNumberId, string $token, string $pin): bool
    {
        $response = $this->client($token)->post('/'.rawurlencode($phoneNumberId).'/register', ['messaging_product' => 'whatsapp', 'pin' => $pin]);

        return $response->successful() && (bool) data_get($response->json(), 'success', true);
    }

    public function sendText(WhatsappAccount $account, string $to, string $text): array
    {
        return $this->send($account, [
            'to' => $this->digits($to), 'type' => 'text', 'text' => ['preview_url' => false, 'body' => $text],
        ]);
    }

    public function sendMedia(WhatsappAccount $account, string $to, string $url, string $mime, string $filename, string $caption = ''): array
    {
        $type = str_starts_with($mime, 'image/') ? 'image' : (str_starts_with($mime, 'video/') ? 'video' : (str_starts_with($mime, 'audio/') ? 'audio' : 'document'));
        $media = ['link' => $url];
        if ($caption !== '' && $type !== 'audio') {
            $media['caption'] = $caption;
        }
        if ($type === 'document') {
            $media['filename'] = $filename;
        }

        return $this->send($account, ['to' => $this->digits($to), 'type' => $type, $type => $media]);
    }

    /** @return array{0: string, 1: string} media bytes and mime type */
    public function downloadMedia(WhatsappAccount $account, string $mediaId): array
    {
        $token = $this->tokenFor($account);
        $info = $this->json($this->client($token)->get('/'.rawurlencode($mediaId)));
        $url = (string) data_get($info, 'url');
        if (! str_starts_with($url, 'https://')) {
            throw new RuntimeException('WhatsApp media is no longer available.');
        }
        $download = Http::withToken($token)->connectTimeout(10)->timeout(120)->get($url);
        if (! $download->successful()) {
            throw new RuntimeException('WhatsApp media could not be downloaded.');
        }
        $mime = strtolower(trim(strtok((string) ($download->header('Content-Type') ?: data_get($info, 'mime_type')), ';'))) ?: 'application/octet-stream';

        return [$download->body(), $mime];
    }

    public function markRead(WhatsappAccount $account, string $providerMessageId): void
    {
        rescue(fn () => $this->client($this->tokenFor($account))
            ->post('/'.rawurlencode($account->phone_number_id).'/messages', ['messaging_product' => 'whatsapp', 'status' => 'read', 'message_id' => $providerMessageId]), null, false);
    }

    /** Meta signs every webhook body with the app secret: X-Hub-Signature-256: sha256=<hmac>. */
    public function signatureValid(string $body, ?string $header): bool
    {
        $secret = (string) config('services.whatsapp_cloud.app_secret');
        if ($secret === '' || ! is_string($header) || ! str_starts_with($header, 'sha256=')) {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $body, $secret), substr($header, 7));
    }

    public function tokenFor(WhatsappAccount $account): string
    {
        $token = rescue(fn () => decrypt((string) $account->access_token_encrypted), null, false);
        if (! is_string($token) || $token === '') {
            throw new RuntimeException('This WhatsApp number has no valid access token. Connect it again.');
        }

        return $token;
    }

    private function send(WhatsappAccount $account, array $message): array
    {
        $response = $this->client($this->tokenFor($account))
            ->post('/'.rawurlencode($account->phone_number_id).'/messages', ['messaging_product' => 'whatsapp', 'recipient_type' => 'individual'] + $message);
        if (! $response->successful()) {
            $code = (int) data_get($response->json(), 'error.code');
            // 131047: more than 24 hours since the customer's last message. Only an approved template may start a chat then.
            $hint = $code === 131047 ? ' More than 24 hours have passed since this customer last wrote. WhatsApp allows only an approved template message now.' : '';
            throw new RuntimeException($this->errorMessage($response).$hint);
        }

        return $response->json() ?? [];
    }

    private function client(?string $token = null): PendingRequest
    {
        $client = Http::baseUrl('https://graph.facebook.com/'.trim((string) config('services.whatsapp_cloud.graph_version', 'v23.0'), '/'))
            ->acceptJson()->connectTimeout(10)->timeout(30);

        return $token ? $client->withToken($token) : $client;
    }

    private function json(\Illuminate\Http\Client\Response $response): array
    {
        if (! $response->successful()) {
            throw new RuntimeException($this->errorMessage($response));
        }

        return $response->json() ?? [];
    }

    private function errorMessage(\Illuminate\Http\Client\Response $response): string
    {
        $error = data_get($response->json(), 'error', []);
        $message = (string) (data_get($error, 'error_user_msg') ?: data_get($error, 'message') ?: 'WhatsApp (Meta) request failed.');

        return 'WhatsApp: '.$message;
    }

    private function digits(string $number): string
    {
        return preg_replace('/\D+/', '', $number) ?: $number;
    }
}
