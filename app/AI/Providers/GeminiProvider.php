<?php

namespace App\AI\Providers;

use App\AI\Contracts\AiProvider;
use App\AI\Data\ChatRequest;
use App\AI\Data\ChatResult;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GeminiProvider implements AiProvider
{
    public function chat(ChatRequest $request): ChatResult
    {
        $started = hrtime(true);
        $response = Http::baseUrl(config('services.gemini.base_url'))->withQueryParameters(['key' => config('services.gemini.api_key')])->acceptJson()->timeout(45)->retry(2, 500)->post("/models/{$request->model}:generateContent", [
            'systemInstruction' => ['parts' => [['text' => $request->systemPrompt]]],
            'contents' => collect($request->messages)->map(fn ($m) => [
                'role' => $m['role'] === 'assistant' ? 'model' : 'user',
                'parts' => is_array($m['content']) ? collect($m['content'])->map(fn ($part) => $part['type'] === 'image'
                    ? ['inline_data' => ['mime_type' => $part['mime_type'], 'data' => $part['data']]]
                    : ['text' => $part['text']])->all() : [['text' => $m['content']]],
            ])->all(),
            'generationConfig' => ['temperature' => $request->temperature, 'maxOutputTokens' => $request->maxTokens],
        ]);
        $response->throw();
        $data = $response->json();
        $text = data_get($data, 'candidates.0.content.parts.0.text');
        if (! is_string($text) || trim($text) === '') {
            throw new RuntimeException('Gemini returned no text output.');
        }

        return new ChatResult(trim($text), (int) data_get($data, 'usageMetadata.promptTokenCount', 0), (int) data_get($data, 'usageMetadata.candidatesTokenCount', 0), (int) ((hrtime(true) - $started) / 1e6), ['finish_reason' => data_get($data, 'candidates.0.finishReason')]);
    }
}
