<?php

namespace App\AI;

use App\AI\Contracts\AiProvider;
use App\AI\Providers\GeminiProvider;
use App\AI\Providers\OllamaProvider;
use App\AI\Providers\OpenAiProvider;
use InvalidArgumentException;

class AiProviderManager
{
    public function driver(string $code): AiProvider
    {
        return match ($code) {
            'openai' => app(OpenAiProvider::class),'gemini' => app(GeminiProvider::class),'ollama' => app(OllamaProvider::class),default => throw new InvalidArgumentException("Unsupported AI provider [$code].")
        };
    }

    public function configured(string $code): bool
    {
        return $code === 'ollama' ? filled(config('services.ollama.base_url')) : filled(config("services.$code.api_key"));
    }
}
