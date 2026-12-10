<?php

namespace App\AI\Providers;

use App\AI\Contracts\AiProvider;
use App\AI\Data\ChatRequest;
use App\AI\Data\ChatResult;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class OllamaProvider implements AiProvider
{
    public function chat(ChatRequest $request): ChatResult
    {
        $started = hrtime(true);
        $response = Http::baseUrl(config('services.ollama.base_url'))->acceptJson()->timeout(config('services.ollama.timeout', 120))->post('/api/chat', [
            'model' => $request->model, 'stream' => false,
            'messages' => array_merge([['role' => 'system', 'content' => $request->systemPrompt]], $request->messages),
            'options' => ['temperature' => $request->temperature, 'num_predict' => $request->maxTokens],
        ]);
        $response->throw();
        $data = $response->json();
        $text = data_get($data, 'message.content');
        if (! is_string($text) || trim($text) === '') {
            throw new RuntimeException('Ollama returned no text output.');
        }

        return new ChatResult(trim($text), (int) ($data['prompt_eval_count'] ?? 0), (int) ($data['eval_count'] ?? 0), (int) ((hrtime(true) - $started) / 1e6), ['done_reason' => $data['done_reason'] ?? null]);
    }
}
