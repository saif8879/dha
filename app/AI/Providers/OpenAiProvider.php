<?php

namespace App\AI\Providers;

use App\AI\Contracts\AiProvider;
use App\AI\Data\ChatRequest;
use App\AI\Data\ChatResult;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class OpenAiProvider implements AiProvider
{
    public function chat(ChatRequest $request): ChatResult
    {
        $started = hrtime(true);
        $response = Http::baseUrl(config('services.openai.base_url'))->withToken(config('services.openai.api_key'))->acceptJson()->timeout(45)->retry(2, 500)->post('/responses', [
            'model' => $request->model, 'instructions' => $request->systemPrompt,
            'input' => collect($request->messages)->map(fn ($m) => [
                'role' => $m['role'],
                'content' => is_array($m['content']) ? collect($m['content'])->map(fn ($part) => $part['type'] === 'image'
                    ? ['type' => 'input_image', 'image_url' => 'data:'.$part['mime_type'].';base64,'.$part['data']]
                    : ['type' => 'input_text', 'text' => $part['text']])->all() : $m['content'],
            ])->all(),
            'temperature' => $request->temperature, 'max_output_tokens' => $request->maxTokens,
        ]);
        $response->throw();
        $data = $response->json();
        $text = $data['output_text'] ?? collect($data['output'] ?? [])->flatMap(fn ($o) => $o['content'] ?? [])->firstWhere('type', 'output_text')['text'] ?? null;
        if (! is_string($text) || trim($text) === '') {
            throw new RuntimeException('OpenAI returned no text output.');
        }

        return new ChatResult(trim($text), (int) data_get($data, 'usage.input_tokens', 0), (int) data_get($data, 'usage.output_tokens', 0), (int) ((hrtime(true) - $started) / 1e6), ['response_id' => $data['id'] ?? null]);
    }
}
