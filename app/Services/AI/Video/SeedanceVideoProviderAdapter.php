<?php

namespace App\Services\AI\Video;

use App\Models\AiModel;
use Illuminate\Support\Facades\Http;

class SeedanceVideoProviderAdapter implements VideoProviderAdapter
{
    public function supports(AiModel $model): bool
    {
        return in_array($model->provider->code, ['seedance', 'bytedance'], true);
    }

    public function configured(AiModel $model): bool
    {
        return filled(config('services.seedance.api_key')) && filled($model->provider->api_base_url ?: config('services.seedance.base_url'));
    }

    private function client(AiModel $m)
    {
        return Http::baseUrl($m->provider->api_base_url ?: config('services.seedance.base_url'))->withToken(config('services.seedance.api_key'))->acceptJson();
    }

    public function start(AiModel $m, array $i, array $p): array
    {
        $payload = ['model' => $m->code, 'prompt' => $i['prompt']] + $p;
        if (isset($i['image'])) {
            $payload['image'] = $i['image'];
        }if (isset($i['lastFrame'])) {
            $payload['last_frame'] = $i['lastFrame'];
        }if (isset($i['referenceImages'])) {
            $payload['reference_images'] = $i['referenceImages'];
        }$raw = $this->client($m)->timeout(60)->post(data_get($m->settings, 'start_path', '/video/generations'), $payload)->throw()->json();

        return ['operation' => (string) (data_get($raw, 'id') ?: data_get($raw, 'operation.id') ?: data_get($raw, 'data.id')), 'raw' => $raw];
    }

    public function status(AiModel $m, string $op): array
    {
        $path = str_replace('{id}', urlencode($op), data_get($m->settings, 'status_path', '/video/generations/{id}'));
        $raw = $this->client($m)->timeout(45)->get($path)->throw()->json();
        $state = strtolower((string) (data_get($raw, 'status') ?: data_get($raw, 'data.status')));

        return ['done' => in_array($state, ['completed', 'succeeded', 'failed'], true), 'error' => in_array($state, ['failed', 'error'], true) ? (data_get($raw, 'error.message') ?: data_get($raw, 'message') ?: 'Provider failed') : null, 'video_url' => data_get($raw, 'video_url') ?: data_get($raw, 'data.video_url') ?: data_get($raw, 'output.url'), 'raw' => $raw];
    }

    public function download(AiModel $m, string $url): string
    {
        return Http::timeout(180)->get($url)->throw()->body();
    }
}
