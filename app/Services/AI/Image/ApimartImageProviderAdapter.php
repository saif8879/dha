<?php

namespace App\Services\AI\Image;

use App\Models\AiModel;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class ApimartImageProviderAdapter
{
    private const CREDENTIAL_SLOTS = ['chatgpt25', 'chatgpt26', 'chatgpt2', 'nano_banana_pro', 'nano_banana_2', 'nano_banana_3', 'seedream50pro', 'muse_image_2'];

    private const MODEL_CREDENTIALS = [
        'gpt-image-2-official' => 'chatgpt25',
        'gpt-image-2.6-flare' => 'chatgpt26',
        'gpt-image-2' => 'chatgpt2',
        'gemini-3-pro-image-preview' => 'nano_banana_pro',
        'gemini-3.1-flash-image-preview' => 'nano_banana_2',
        'gemini-nano-banana-3' => 'nano_banana_3',
        'doubao-seedream-5-0-lite' => 'seedream50pro',
        'seedream-5-0-pro' => 'seedream50pro',
        'muse-image-2-ext' => 'muse_image_2',
    ];

    public function configured(AiModel $model): bool
    {
        return $model->provider?->code === 'apimart' && filled($this->keyFor($model));
    }

    /** @return array{0: string, 1: string, 2: array<string, mixed>} */
    public function generate(AiModel $model, string $prompt, string $ratio, array $references = []): array
    {
        $settings = is_array($model->settings) ? $model->settings : [];
        $payload = [
            'model' => (string) ($settings['api_model'] ?? $model->code),
            'prompt' => $prompt,
            // Muse Image takes the ratio as "aspect_ratio"; the other APIMart image models call it "size".
            (($settings['payload_family'] ?? null) === 'muse' ? 'aspect_ratio' : 'size') => $ratio,
            'resolution' => (string) ($settings['resolution'] ?? '2K'),
            'n' => 1,
        ];
        if (filled($settings['quality'] ?? null)) {
            $payload['quality'] = (string) $settings['quality'];
        }
        if ($references !== []) {
            $payload['image_urls'] = array_map(
                fn (array $reference): string => 'data:'.($reference['mime'] ?? 'image/png').';base64,'.base64_encode($reference['bytes']),
                $references
            );
        }

        $submitted = $this->request($model)
            ->timeout(max(30, (int) config('services.apimart.image_submit_timeout', 180)))
            ->post('/v1/images/generations', $payload)
            ->throw()
            ->json();
        $taskId = data_get($submitted, 'data.0.task_id') ?: data_get($submitted, 'data.task_id') ?: data_get($submitted, 'task_id');
        if (! is_string($taskId) || $taskId === '') {
            throw new RuntimeException('APIMart did not return an image task ID.');
        }

        $task = $this->waitForCompletion($model, $taskId);
        $url = data_get($task, 'result.images.0.url.0')
            ?: data_get($task, 'result.images.0.url')
            ?: data_get($task, 'result.images.0')
            ?: data_get($task, 'output.0.url')
            ?: data_get($task, 'image_url');
        if (! is_string($url) || ! str_starts_with($url, 'https://')) {
            throw new RuntimeException('APIMart completed the task without a valid image URL.');
        }

        $download = Http::connectTimeout(15)->timeout(180)->get($url)->throw();
        $mime = strtolower(trim(strtok((string) $download->header('Content-Type'), ';')));
        if (! str_starts_with($mime, 'image/')) {
            $mime = 'image/png';
        }

        return [$download->body(), $mime, [
            'provider_response' => $task,
            'provider_task_id' => $taskId,
            'provider_model' => $payload['model'],
            'usage' => $task['usage'] ?? null,
        ]];
    }

    private function waitForCompletion(AiModel $model, string $taskId): array
    {
        $timeoutSeconds = max(30, (int) config('services.apimart.image_poll_timeout', 240));
        $pollMilliseconds = max(0, (int) config('services.apimart.image_poll_interval_ms', 3000));
        $startedAt = microtime(true);
        do {
            if ($pollMilliseconds > 0) {
                usleep($pollMilliseconds * 1000);
            }
            $response = $this->request($model)->get('/v1/tasks/'.urlencode($taskId), ['language' => 'en'])->throw()->json();
            $task = data_get($response, 'data', $response);
            if (is_array($task) && array_is_list($task) && is_array($task[0] ?? null)) {
                $task = $task[0];
            }
            if (! is_array($task)) {
                throw new RuntimeException('APIMart returned an invalid image task response.');
            }
            $status = strtolower((string) ($task['status'] ?? $task['state'] ?? ''));
            if (in_array($status, ['completed', 'succeeded', 'success'], true)) {
                return $task;
            }
            if (in_array($status, ['failed', 'failure', 'cancelled', 'canceled', 'error'], true)) {
                $providerError = $task['error'] ?? null;
                $message = is_string($providerError) ? $providerError : data_get($providerError, 'message');
                throw new RuntimeException((string) ($message ?: data_get($task, 'message') ?: "APIMart marked the image task as {$status}."));
            }
        } while ((microtime(true) - $startedAt) < $timeoutSeconds);

        throw new RuntimeException('APIMart image generation timed out.');
    }

    private function request(AiModel $model): PendingRequest
    {
        $slot = $this->credentialSlot($model);
        $key = $this->keyFor($model);
        if (! filled($key)) {
            throw new RuntimeException("APIMart image credential for {$slot} is not configured.");
        }

        return Http::baseUrl(rtrim((string) config('services.apimart.base_url'), '/'))
            ->withToken($key)->acceptJson()->withOptions(['force_ip_resolve' => 'v4'])
            ->connectTimeout(10)->timeout(60);
    }

    private function keyFor(AiModel $model): ?string
    {
        $slot = $this->credentialSlot($model);
        if (! in_array($slot, self::CREDENTIAL_SLOTS, true)) {
            return null;
        }
        $key = config('services.apimart.image_keys.'.$slot);
        if (is_string($key) && trim($key) !== '') {
            return trim($key);
        }

        $fallback = config('services.apimart.key');

        return is_string($fallback) && trim($fallback) !== '' ? trim($fallback) : null;
    }

    private function credentialSlot(AiModel $model): string
    {
        $slot = strtolower(trim((string) data_get($model->settings, 'credential_key', '')));
        if (in_array($slot, self::CREDENTIAL_SLOTS, true)) {
            return $slot;
        }

        $settings = is_array($model->settings) ? $model->settings : [];
        $apiModel = strtolower(trim((string) ($settings['api_model'] ?? '')));
        $modelCode = strtolower(trim((string) $model->code));

        return self::MODEL_CREDENTIALS[$apiModel]
            ?? self::MODEL_CREDENTIALS[$modelCode]
            ?? $slot;
    }
}
