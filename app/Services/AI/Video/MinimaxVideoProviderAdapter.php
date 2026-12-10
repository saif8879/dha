<?php

namespace App\Services\AI\Video;

use App\Models\AiModel;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MinimaxVideoProviderAdapter implements VideoProviderAdapter
{
    public function supports(AiModel $model): bool
    {
        return $model->provider->code === 'minimax';
    }

    public function configured(AiModel $model): bool
    {
        return filled(config('services.minimax.api_key'));
    }

    private function request(string $path, array $data, bool $post = false): array
    {
        // Fixed origin: never send the credential to a model-configured media URL.
        $client = Http::baseUrl('https://api.minimax.io')->withToken(config('services.minimax.api_key'))->acceptJson()->connectTimeout(10)->timeout(60);
        $response = $post ? $client->post($path, $data) : $client->get($path, $data);
        if (! $response->successful()) {
            throw new RuntimeException('MiniMax request failed (HTTP '.$response->status().').');
        }
        $raw = $response->json();
        if ((int) data_get($raw, 'base_resp.status_code') === 1008) {
            throw new \Symfony\Component\HttpKernel\Exception\HttpException(503, 'MiniMax video generation is unavailable because the provider API balance is insufficient. Please contact support to top up MiniMax. Adding Dhanode credits will not resolve this issue.');
        }
        if (! is_array($raw) || (string) data_get($raw, 'base_resp.status_code', -1) !== '0') {
            throw new RuntimeException('MiniMax rejected the request (code '.(int) data_get($raw, 'base_resp.status_code', -1).'). Check provider balance and configuration.');
        }
        return $raw;
    }

    public function start(AiModel $model, array $instance, array $parameters): array
    {
        if ($model->code !== 'MiniMax-Hailuo-2.3') {
            throw new RuntimeException('Unsupported MiniMax video model.');
        }
        if (mb_strlen($instance['prompt']) > 2000) {
            throw new RuntimeException('MiniMax video prompt must not exceed 2000 characters.');
        }
        if (isset($instance['lastFrame']) || ! empty($instance['referenceImages'])) {
            throw new RuntimeException('This MiniMax model supports one starting image, not end-frame or multiple-reference mode.');
        }
        if ((int) $parameters['durationSeconds'] !== 6 || strtoupper($parameters['resolution']) !== '1080P') {
            throw new RuntimeException('This MiniMax configuration supports 6-second, 1080p video.');
        }
        $payload = ['model' => $model->code, 'prompt' => $instance['prompt'], 'duration' => 6, 'resolution' => '1080P', 'prompt_optimizer' => false];
        if (isset($instance['image'])) {
            $image = $instance['image'];
            $payload['first_frame_image'] = 'data:'.$image['mimeType'].';base64,'.$image['bytesBase64Encoded'];
        }
        $raw = $this->request('/v1/video_generation', $payload, true);
        if (empty($raw['task_id'])) {
            throw new RuntimeException('MiniMax returned no task identifier.');
        }
        return ['operation' => (string) $raw['task_id'], 'raw' => $raw];
    }

    public function status(AiModel $model, string $operation): array
    {
        $raw = $this->request('/v1/query/video_generation', ['task_id' => $operation]);
        $state = $raw['status'] ?? '';
        if ($state === 'Fail') {
            return ['done' => true, 'error' => 'MiniMax video generation failed.', 'video_url' => null, 'raw' => $raw];
        }
        if (in_array($state, ['Preparing', 'Queueing', 'Processing'], true)) {
            return ['done' => false, 'error' => null, 'video_url' => null, 'raw' => $raw];
        }
        if ($state !== 'Success' || empty($raw['file_id'])) {
            throw new RuntimeException('MiniMax returned an invalid task status.');
        }
        $file = $this->request('/v1/files/retrieve', ['file_id' => $raw['file_id']]);
        $url = data_get($file, 'file.download_url');
        if (! is_string($url) || ! str_starts_with($url, 'https://')) {
            throw new RuntimeException('MiniMax video download is not available yet.');
        }
        return ['done' => true, 'error' => null, 'video_url' => $url, 'raw' => $raw];
    }

    public function download(AiModel $model, string $url): string
    {
        if (! str_starts_with($url, 'https://')) {
            throw new RuntimeException('Invalid MiniMax media URL.');
        }
        // Signed CDN URL does not need the API credential.
        return Http::connectTimeout(10)->timeout(180)->get($url)->throw()->body();
    }
}
