<?php

namespace App\Services\AI\Video;

use App\Models\AiModel;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ApimartVideoProviderAdapter implements VideoProviderAdapter
{
    private const CREDENTIAL_SLOTS = ['omni', 'seedance25', 'seedance20', 'kling', 'grok', 'minimax'];

    public function supports(AiModel $model): bool
    {
        return $model->provider->code === 'apimart';
    }

    public function configured(AiModel $model): bool
    {
        return filled($this->keyFor($model));
    }

    public function start(AiModel $model, array $instance, array $parameters): array
    {
        $payload = $this->payload($model, $instance, $parameters);
        $images = [];

        if (isset($instance['image'])) {
            $images[] = ['url' => $this->uploadInlineImage($model, $instance['image']), 'role' => 'first_frame'];
        }
        if (isset($instance['lastFrame'])) {
            $images[] = ['url' => $this->uploadInlineImage($model, $instance['lastFrame']), 'role' => 'last_frame'];
        }
        foreach ((array) ($instance['referenceImages'] ?? []) as $reference) {
            if (is_array($reference['image'] ?? null)) {
                $images[] = ['url' => $this->uploadInlineImage($model, $reference['image']), 'role' => 'any_frame'];
            }
        }

        $payload = $this->withImages($payload, $images, $this->payloadFamily($model), $parameters);
        $response = $this->request($model)
            ->timeout(max(30, (int) config('services.apimart.submit_timeout', 180)))
            ->post('/v1/videos/generations', $payload)
            ->throw()
            ->json();
        $operation = data_get($response, 'data.0.task_id')
            ?: data_get($response, 'data.task_id')
            ?: data_get($response, 'data.id')
            ?: data_get($response, 'task_id')
            ?: data_get($response, 'id');

        if (! is_string($operation) || $operation === '') {
            throw new RuntimeException('APIMart did not return a video task ID.');
        }

        return ['operation' => $operation, 'raw' => $response];
    }

    public function status(AiModel $model, string $operation): array
    {
        $response = $this->request($model)
            ->get('/v1/tasks/'.urlencode($operation), ['language' => 'en'])
            ->throw()
            ->json();
        $raw = data_get($response, 'data', $response);
        if (is_array($raw) && array_is_list($raw) && is_array($raw[0] ?? null)) {
            $raw = $raw[0];
        }
        if (! is_array($raw)) {
            throw new RuntimeException('APIMart returned an invalid task response.');
        }

        $state = strtolower((string) ($raw['status'] ?? $raw['state'] ?? ''));
        $failed = in_array($state, ['failed', 'failure', 'cancelled', 'canceled', 'error'], true);
        $done = $failed || in_array($state, ['completed', 'succeeded', 'success'], true);
        $providerError = $raw['error'] ?? null;
        $error = is_string($providerError) ? $providerError : data_get($providerError, 'message');

        return [
            'done' => $done,
            'error' => $failed ? (string) ($error ?: data_get($raw, 'message') ?: "APIMart marked the task as {$state}.") : null,
            'video_url' => data_get($raw, 'result.videos.0.url.0')
                ?: data_get($raw, 'result.videos.0.url')
                ?: data_get($raw, 'result.video_url')
                ?: data_get($raw, 'output.url')
                ?: data_get($raw, 'video_url'),
            'progress' => data_get($raw, 'progress_percent') ?: data_get($raw, 'progress'),
            'raw' => $raw,
        ];
    }

    public function download(AiModel $model, string $url): string
    {
        if (! str_starts_with($url, 'https://')) {
            throw new RuntimeException('APIMart returned an invalid media URL.');
        }

        // Provider credentials are intentionally not forwarded to signed CDN URLs.
        return Http::timeout(180)->connectTimeout(15)->get($url)->throw()->body();
    }

    private function payload(AiModel $model, array $instance, array $parameters): array
    {
        $apiModel = (string) (data_get($model->settings, 'api_model') ?: $model->code ?: config('services.apimart.video_model'));
        $prompt = (string) ($instance['prompt'] ?? '');
        $ratio = (string) ($parameters['aspectRatio'] ?? '16:9');
        $resolution = (string) ($parameters['resolution'] ?? '720p');
        $duration = (int) ($parameters['durationSeconds'] ?? 5);
        $audio = (bool) ($parameters['generateAudio'] ?? false);

        return match ($this->payloadFamily($model)) {
            'veo' => [
                'model' => $apiModel,
                'prompt' => $prompt,
                'duration' => $duration,
                'aspect_ratio' => $ratio,
                'resolution' => $resolution,
            ],
            'omni', 'omni_ext' => [
                'model' => $apiModel,
                'prompt' => $prompt,
                'duration' => $duration,
                'resolution' => $resolution,
                'aspect_ratio' => $ratio,
            ],
            'seedance' => [
                'model' => $apiModel,
                'prompt' => $prompt,
                'size' => $ratio,
                'resolution' => $resolution,
                'duration' => $duration,
                'generate_audio' => $audio,
            ],
            'kling' => [
                'model' => $apiModel,
                'prompt' => $prompt,
                'mode' => match (strtolower($resolution)) {
                    '1080p' => 'pro',
                    '4k' => '4k',
                    default => 'std',
                },
                'duration' => $duration,
                'aspect_ratio' => $ratio,
                'audio' => $audio,
            ],
            'grok' => [
                'model' => $apiModel,
                'prompt' => $prompt,
                'size' => $ratio,
                'duration' => $duration,
                'resolution' => $resolution,
            ],
            'minimax' => [
                'model' => $apiModel,
                'prompt' => $prompt,
                'duration' => $duration,
                'resolution' => strtolower($resolution),
                'prompt_optimizer' => false,
                'fast_pretreatment' => false,
                'watermark' => false,
            ],
            default => [
                'model' => $apiModel,
                'prompt' => $prompt,
                'size' => $ratio,
                'resolution' => $resolution,
                'duration' => $duration,
                'generate_audio' => $audio,
            ],
        };
    }

    private function withImages(array $payload, array $images, string $family, array $parameters): array
    {
        if ($images === []) {
            return $payload;
        }

        if ($family === 'minimax') {
            $payload['first_frame_image'] = $images[0]['url'];

            return $payload;
        }
        if (in_array($family, ['omni', 'omni_ext'], true)) {
            if (! in_array(count($images), [1, 3], true)) {
                throw new RuntimeException('Omni supports exactly one frame image or three reference images.');
            }
            $payload['generation_type'] = ($parameters['inputMode'] ?? 'standard') === 'any_frame' ? 'reference' : 'frame';
            $payload['image_urls'] = array_values(array_column($images, 'url'));

            return $payload;
        }
        if ($family === 'veo') {
            $payload['generation_type'] = ($parameters['inputMode'] ?? 'standard') === 'any_frame' ? 'reference' : 'frame';
            $payload['image_urls'] = array_values(array_column($images, 'url'));

            return $payload;
        }
        if ($family === 'kling' && ($parameters['inputMode'] ?? 'standard') === 'start_end') {
            $payload['image_with_roles'] = array_map(
                fn (array $image) => ['url' => $image['url'], 'role' => $image['role'] === 'any_frame' ? 'reference' : $image['role']],
                $images
            );

            return $payload;
        }
        if ($family === 'seedance' && collect($images)->contains(fn (array $image) => $image['role'] !== 'any_frame')) {
            // APIMart requires adaptive sizing whenever Seedance is driven by
            // a first and/or last frame. A fixed ratio is valid only for
            // prompt-only and reference-only jobs.
            $payload['size'] = 'adaptive';
            $payload['image_with_roles'] = array_map(fn ($image) => ['url' => $image['url'], 'role' => $image['role'] === 'any_frame' ? 'reference_image' : $image['role']], $images);

            return $payload;
        }
        if (in_array($family, ['grok', 'kling'], true)) {
            $payload['image_urls'] = array_values(array_column($images, 'url'));

            return $payload;
        }

        if (collect($images)->every(fn (array $image) => $image['role'] === 'any_frame')) {
            $payload['image_urls'] = array_values(array_column($images, 'url'));
        } else {
            $payload['image_with_roles'] = array_map(fn ($image) => ['url' => $image['url'], 'role' => $image['role'] === 'any_frame' ? 'reference_image' : $image['role']], $images);
        }

        return $payload;
    }

    private function uploadInlineImage(AiModel $model, array $image): string
    {
        $bytes = base64_decode((string) ($image['bytesBase64Encoded'] ?? ''), true);
        if ($bytes === false || $bytes === '') {
            throw new RuntimeException('The selected reference image could not be prepared for APIMart.');
        }
        $mime = (string) ($image['mimeType'] ?? 'image/png');
        $extension = str_contains($mime, 'jpeg') ? 'jpg' : (str_contains($mime, 'webp') ? 'webp' : 'png');
        $response = $this->request($model)
            ->attach('file', $bytes, 'reference.'.$extension)
            ->post('/v1/uploads/images')
            ->throw();
        $url = $response->json('url') ?: $response->json('data.url');
        if (! is_string($url) || $url === '') {
            throw new RuntimeException('APIMart did not return an uploaded image URL.');
        }

        return $url;
    }

    private function request(AiModel $model): PendingRequest
    {
        $key = $this->keyFor($model);
        if (! filled($key)) {
            throw new RuntimeException('APIMart credential for '.$this->credentialSlot($model).' is not configured.');
        }

        return Http::baseUrl(rtrim((string) config('services.apimart.base_url'), '/'))
            ->withToken($key)
            ->acceptJson()
            // APIMart keys are allowlisted against the production IPv4.
            // The host also has IPv6, so force Guzzle/cURL to avoid randomly
            // reaching APIMart from an unlisted IPv6 address.
            ->withOptions(['force_ip_resolve' => 'v4'])
            ->connectTimeout(10)
            ->timeout(60);
    }

    private function keyFor(AiModel $model): ?string
    {
        $slot = $this->credentialSlot($model);
        if (in_array($slot, self::CREDENTIAL_SLOTS, true)) {
            $key = config('services.apimart.keys.'.$slot);

            if (is_string($key) && trim($key) !== '') {
                return trim($key);
            }
        }

        $fallback = config('services.apimart.key');

        return is_string($fallback) && trim($fallback) !== '' ? trim($fallback) : null;
    }

    private function credentialSlot(AiModel $model): string
    {
        $configured = strtolower(trim((string) data_get($model->settings, 'credential_key', '')));
        if ($configured !== '') {
            return $configured;
        }

        $code = strtolower($model->code);

        return match (true) {
            str_contains($code, 'veo') => 'veo',
            str_contains($code, 'omni') => 'omni',
            str_contains($code, 'seedance-2.5') => 'seedance25',
            str_contains($code, 'seedance-2.0') => 'seedance20',
            str_contains($code, 'kling') => 'kling',
            str_contains($code, 'grok') => 'grok',
            str_contains($code, 'minimax'), str_contains($code, 'hailuo') => 'minimax',
            default => 'legacy',
        };
    }

    private function payloadFamily(AiModel $model): string
    {
        $configured = strtolower(trim((string) data_get($model->settings, 'payload_family', '')));
        if ($configured !== '') {
            return $configured;
        }

        $code = strtolower($model->code);

        return match (true) {
            str_contains($code, 'veo') => 'veo',
            str_contains($code, 'omni') => 'omni',
            str_contains($code, 'seedance') => 'seedance',
            str_contains($code, 'kling') => 'kling',
            str_contains($code, 'grok') => 'grok',
            str_contains($code, 'minimax'), str_contains($code, 'hailuo') => 'minimax',
            default => 'generic',
        };
    }
}
