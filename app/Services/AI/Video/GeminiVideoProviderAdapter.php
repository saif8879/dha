<?php

namespace App\Services\AI\Video;

use App\Models\AiModel;
use Illuminate\Support\Facades\Http;

class GeminiVideoProviderAdapter implements VideoProviderAdapter
{
    public function supports(AiModel $model): bool
    {
        return $model->provider->code === 'gemini';
    }

    public function configured(AiModel $model): bool
    {
        return filled(config('services.gemini.api_key'));
    }

    public function start(AiModel $model, array $instance, array $parameters): array
    {
        $raw = Http::baseUrl(config('services.gemini.base_url'))->withHeaders(['x-goog-api-key' => config('services.gemini.api_key')])->acceptJson()->timeout(60)->post("/models/{$model->code}:predictLongRunning", ['instances' => [$instance], 'parameters' => $parameters])->throw()->json();

        return ['operation' => data_get($raw, 'name'), 'raw' => $raw];
    }

    public function status(AiModel $model, string $operation): array
    {
        $raw = Http::baseUrl(config('services.gemini.base_url'))->withHeaders(['x-goog-api-key' => config('services.gemini.api_key')])->acceptJson()->timeout(45)->get('/'.ltrim($operation, '/'))->throw()->json();

        return ['done' => (bool) data_get($raw, 'done', false), 'error' => data_get($raw, 'error.message'), 'video_url' => data_get($raw, 'response.generateVideoResponse.generatedSamples.0.video.uri'), 'raw' => $raw];
    }

    public function download(AiModel $model, string $url): string
    {
        return Http::withHeaders(['x-goog-api-key' => config('services.gemini.api_key')])->timeout(180)->get($url)->throw()->body();
    }
}
