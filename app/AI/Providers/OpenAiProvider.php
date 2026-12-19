<?php

namespace App\AI\Providers;

use App\AI\Contracts\AiProvider;
use App\AI\Data\ChatRequest;
use App\AI\Data\ChatResult;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class OpenAiProvider implements AiProvider
{
    public function chat(ChatRequest $request): ChatResult
    {
        $started = hrtime(true);
        $payload = [
            'model' => $request->model, 'instructions' => $request->systemPrompt,
            'input' => collect($request->messages)->map(fn ($m) => [
                'role' => $m['role'],
                'content' => is_array($m['content']) ? collect($m['content'])->map(fn ($part) => $part['type'] === 'image'
                    ? ['type' => 'input_image', 'image_url' => 'data:'.$part['mime_type'].';base64,'.$part['data']]
                    : ['type' => 'input_text', 'text' => $part['text']])->all() : $m['content'],
            ])->all(),
            'temperature' => $request->temperature, 'max_output_tokens' => $request->maxTokens,
        ];
        $response = $this->send($payload);
        // Reasoning-style models (GPT-5 and later, such as gpt-6-luna) reject temperature: send the request again without it.
        if ($response->status() === 400 && str_contains((string) data_get($response->json(), 'error.message'), "'temperature'")) {
            unset($payload['temperature']);
            $response = $this->send($payload);
        }
        $response->throw();
        $data = $response->json();
        // Reasoning tokens count against max_output_tokens. When they used up the budget before the answer was
        // finished, ask once more with room for both, so a short JSON answer is not cut off halfway.
        $reasoning = (int) data_get($data, 'usage.output_tokens_details.reasoning_tokens', 0);
        if (($data['status'] ?? null) === 'incomplete' && data_get($data, 'incomplete_details.reason') === 'max_output_tokens' && $reasoning > 0) {
            $payload['max_output_tokens'] = min(8192, $request->maxTokens + max($request->maxTokens, 2 * $reasoning));
            $response = $this->send($payload);
            $response->throw();
            $data = $response->json();
        }
        $text = $data['output_text'] ?? collect($data['output'] ?? [])->flatMap(fn ($o) => $o['content'] ?? [])->firstWhere('type', 'output_text')['text'] ?? null;
        if (! is_string($text) || trim($text) === '') {
            throw new RuntimeException('OpenAI returned no text output.');
        }

        return new ChatResult(trim($text), (int) data_get($data, 'usage.input_tokens', 0), (int) data_get($data, 'usage.output_tokens', 0), (int) ((hrtime(true) - $started) / 1e6), ['response_id' => $data['id'] ?? null]);
    }

    /** Posts to the Responses API, retrying only connection failures and server errors; a 4xx comes back as is. */
    private function send(array $payload): Response
    {
        return Http::baseUrl(config('services.openai.base_url'))->withToken(config('services.openai.api_key'))->acceptJson()->timeout(45)
            ->retry(2, 500, fn ($exception) => $exception instanceof ConnectionException
                || ($exception instanceof RequestException && $exception->response->serverError()), false)
            ->post('/responses', $payload);
    }
}
