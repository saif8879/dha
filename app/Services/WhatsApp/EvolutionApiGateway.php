<?php

namespace App\Services\WhatsApp;

use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class EvolutionApiGateway
{
    /** Whether WhatsApp numbers can be linked by QR code on this server. Every page that offers it asks this. */
    public static function configured(): bool
    {
        return (bool) config('services.evolution.enabled') && filled(config('services.evolution.base_url')) && filled(config('services.evolution.api_key'));
    }

    private function client()
    {
        if (! self::configured()) {
            throw new RuntimeException('Evolution API is not configured.');
        }

        return Http::baseUrl(rtrim(config('services.evolution.base_url'), '/'))
            ->withHeaders(['apikey' => config('services.evolution.api_key')])
            ->acceptJson()
            ->timeout(30)
            ->retry(2, 500);
    }

    public function createInstance(string $instance): array
    {
        $response = $this->client()->post('/instance/create', [
            'instanceName' => $instance,
            'qrcode' => true,
            'integration' => 'WHATSAPP-BAILEYS',
        ]);
        $response->throw();

        return $response->json() ?? [];
    }

    public function createQrSession(string $instanceName): array
    {
        $response = $this->client()->post('/instance/create', [
            'instanceName' => $instanceName,
            'qrcode' => true,
            'integration' => 'WHATSAPP-BAILEYS',
        ]);

        if ($response->failed() && $response->status() === 409) {
            return $this->connect($instanceName);
        }

        $response->throw();
        $payload = $response->json() ?? [];
        $qr = $this->extractQr($payload);

        if (! $qr) {
            $payload = $this->connect($instanceName);
            $qr = $this->extractQr($payload);
        }

        if (! $qr && ! in_array(Str::lower((string) data_get($payload, 'instance.state')), ['open', 'connected', 'online'], true)) {
            throw new RuntimeException($this->providerError($payload) ?: 'WhatsApp provider did not return a QR code. Check WhatsApp network access and provider logs.');
        }

        return array_merge($payload, [
            'instance_name' => $instanceName,
            'qr_code' => $qr,
            'qr_code_image' => $qr ? $this->qrImage($qr) : null,
        ]);
    }

    public function connect(string $instance): array
    {
        $response = $this->client()->get('/instance/connect/'.rawurlencode($instance));
        $response->throw();
        $payload = $response->json() ?? [];
        $qr = $this->extractQr($payload);

        return array_merge($payload, [
            'instance_name' => $instance,
            'qr_code' => $qr,
            'qr_code_image' => $qr ? $this->qrImage($qr) : null,
        ]);
    }

    public function connectionState(string $instance): array
    {
        $response = $this->client()->get('/instance/connectionState/'.rawurlencode($instance));
        $response->throw();

        return $response->json() ?? [];
    }

    public function instance(string $instance): array
    {
        $response = $this->client()->get('/instance/fetchInstances', ['instanceName' => $instance]);
        $response->throw();
        $data = $response->json();

        return is_array($data) && array_is_list($data) ? ($data[0] ?? []) : ($data ?: []);
    }

    public function logout(string $instance): void
    {
        $response = $this->client()->delete('/instance/logout/'.rawurlencode($instance));
        if (! $response->successful() && $response->status() !== 404) {
            $response->throw();
        }
    }

    public function sendText(string $instance, string $number, string $text): array
    {
        $response = $this->client()->post('/message/sendText/'.rawurlencode($instance), [
            'number' => $number,
            'text' => $text,
            'delay' => config('services.evolution.delay_ms', 800),
            'linkPreview' => false,
        ]);
        $response->throw();

        return $response->json() ?? [];
    }

    public function sendDocument(string $instance, string $number, string $url, string $fileName, string $caption = ''): array
    {
        $response = $this->client()->post('/message/sendMedia/'.rawurlencode($instance), [
            'number' => $number,
            'mediatype' => 'document',
            'mimetype' => 'application/vnd.android.package-archive',
            'media' => $url,
            'fileName' => $fileName,
            'caption' => $caption,
        ]);
        $response->throw();

        return $response->json() ?? [];
    }

    public function sendImage(string $instance, string $number, string $url, string $caption = ''): array
    {
        $response = $this->client()->post('/message/sendMedia/'.rawurlencode($instance), [
            'number' => $number,
            'mediatype' => 'image',
            'mimetype' => 'image/png',
            'media' => $url,
            'fileName' => 'concept-sample.png',
            'caption' => $caption,
        ]);
        $response->throw();

        return $response->json() ?? [];
    }

    public function sendMedia(string $instance, string $number, string $url, string $mimeType, string $fileName, string $caption = ''): array
    {
        $mediaType = str_starts_with($mimeType, 'image/') ? 'image'
            : (str_starts_with($mimeType, 'video/') ? 'video' : 'document');
        $response = $this->client()->post('/message/sendMedia/'.rawurlencode($instance), [
            'number' => $number,
            'mediatype' => $mediaType,
            'mimetype' => $mimeType,
            'media' => $url,
            'fileName' => $fileName,
            'caption' => $caption,
        ]);
        $response->throw();

        return $response->json() ?? [];
    }

    public function messages(string $instance, int $page = 1, int $limit = 100): array
    {
        $response = $this->client()->post('/chat/findMessages/'.rawurlencode($instance), [
            'page' => max(1, $page),
            'offset' => min(100, max(1, $limit)),
        ]);
        $response->throw();

        return $response->json('messages') ?: [];
    }

    public function profilePicture(string $instance, string $number): ?string
    {
        $response = $this->client()->post('/chat/fetchProfilePictureUrl/'.rawurlencode($instance), [
            'number' => $number,
        ]);
        if ($response->status() === 404) {
            return null;
        }
        $response->throw();
        foreach (['profilePictureUrl', 'picture', 'url'] as $key) {
            $value = $response->json($key);
            if (is_string($value) && filled($value)) {
                return $value;
            }
        }

        return null;
    }

    public function message(string $instance, string $providerMessageId): ?array
    {
        $response = $this->client()->post('/chat/findMessages/'.rawurlencode($instance), [
            'where' => ['key' => ['id' => $providerMessageId]],
            'page' => 1,
            'offset' => 1,
        ]);
        $response->throw();
        $messages = $response->json('messages.records') ?: $response->json('messages') ?: [];

        return is_array($messages) ? ($messages[0] ?? null) : null;
    }

    public function mediaBase64(string $instance, array $message): array
    {
        $response = $this->client()->post('/chat/getBase64FromMediaMessage/'.rawurlencode($instance), [
            'message' => $message,
            'convertToMp4' => false,
        ]);
        $response->throw();

        return $response->json() ?? [];
    }

    public function qrFromPayload(array $payload): array
    {
        $qr = $this->extractQr($payload);

        return [
            'qr_code' => $qr,
            'qr_code_image' => $qr ? $this->qrImage($qr) : null,
        ];
    }

    private function extractQr(array $payload): ?string
    {
        foreach (['qrcode.base64', 'qrcode.code', 'base64', 'code', 'qr', 'qrCode'] as $key) {
            $value = data_get($payload, $key);
            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return null;
    }

    private function providerError(array $payload): ?string
    {
        foreach (['error.message', 'error', 'message'] as $key) {
            $value = data_get($payload, $key);
            if (is_string($value) && $value !== '') {
                return $value;
            }
        }

        return null;
    }

    private function qrImage(string $qr): string
    {
        if (Str::startsWith($qr, 'data:image')) {
            return $qr;
        }

        if (Str::startsWith($qr, ['iVBOR', '/9j/', 'R0lGOD'])) {
            return 'data:image/png;base64,'.$qr;
        }

        $renderer = new ImageRenderer(new RendererStyle(280, 2), new SvgImageBackEnd);
        $svg = (new Writer($renderer))->writeString($qr);

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
