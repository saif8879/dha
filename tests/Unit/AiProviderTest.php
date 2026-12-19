<?php

namespace Tests\Unit;

use App\AI\Data\ChatRequest;
use App\AI\Providers\GeminiProvider;
use App\AI\Providers\OllamaProvider;
use App\AI\Providers\OpenAiProvider;
use App\Services\WhatsApp\EvolutionApiGateway;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AiProviderTest extends TestCase
{
    private function request(): ChatRequest
    {
        return new ChatRequest('test-model', 'Use approved facts only.', [['role' => 'user', 'content' => 'Hello']], 0.2, 100);
    }

    public function test_openai_response_is_normalized(): void
    {
        config(['services.openai' => ['api_key' => 'test', 'base_url' => 'https://openai.test/v1']]);
        Http::fake(['openai.test/*' => Http::response(['id' => 'resp_1', 'output_text' => 'OpenAI reply', 'usage' => ['input_tokens' => 10, 'output_tokens' => 4]])]);
        $result = app(OpenAiProvider::class)->chat($this->request());
        $this->assertSame('OpenAI reply', $result->text);
        $this->assertSame(10, $result->inputTokens);
    }

    public function test_openai_sends_again_without_temperature_when_the_model_rejects_it(): void
    {
        config(['services.openai' => ['api_key' => 'test', 'base_url' => 'https://openai.test/v1']]);
        Http::fake(['openai.test/*' => Http::sequence()
            ->push(['error' => ['code' => 'unsupported_parameter', 'message' => "Unsupported parameter: 'temperature' is not supported with this model.", 'param' => 'temperature']], 400)
            ->push(['id' => 'resp_2', 'output_text' => 'Luna reply', 'usage' => ['input_tokens' => 12, 'output_tokens' => 5]])]);
        $result = app(OpenAiProvider::class)->chat(new ChatRequest('gpt-6-luna', 'Use approved facts only.', [['role' => 'user', 'content' => 'Hello']], 0.2, 100));
        $this->assertSame('Luna reply', $result->text);
        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => $request['model'] === 'gpt-6-luna' && array_key_exists('temperature', $request->data()));
        Http::assertSent(fn ($request) => $request['model'] === 'gpt-6-luna' && ! array_key_exists('temperature', $request->data()) && $request['max_output_tokens'] === 100);
    }

    public function test_openai_asks_again_with_more_room_when_reasoning_used_up_the_output_budget(): void
    {
        config(['services.openai' => ['api_key' => 'test', 'base_url' => 'https://openai.test/v1']]);
        Http::fake(['openai.test/*' => Http::sequence()
            ->push(['id' => 'resp_cut', 'status' => 'incomplete', 'incomplete_details' => ['reason' => 'max_output_tokens'], 'output_text' => '{"script": "Hello, this is Sharma Sw',
                'usage' => ['input_tokens' => 50, 'output_tokens' => 100, 'output_tokens_details' => ['reasoning_tokens' => 80]]])
            ->push(['id' => 'resp_full', 'status' => 'completed', 'output_text' => '{"script": "Hello from Sharma Sweets."}', 'usage' => ['input_tokens' => 50, 'output_tokens' => 120]])]);
        $result = app(OpenAiProvider::class)->chat(new ChatRequest('gpt-6-luna', 'Return JSON only.', [['role' => 'user', 'content' => 'Write it']], 0.2, 100));
        $this->assertSame('{"script": "Hello from Sharma Sweets."}', $result->text);
        Http::assertSentCount(2);
        Http::assertSent(fn ($request) => $request['max_output_tokens'] === 100);
        Http::assertSent(fn ($request) => $request['max_output_tokens'] === 260);
    }

    public function test_openai_other_client_errors_are_not_retried_and_still_throw(): void
    {
        config(['services.openai' => ['api_key' => 'test', 'base_url' => 'https://openai.test/v1']]);
        Http::fake(['openai.test/*' => Http::response(['error' => ['code' => 'invalid_api_key', 'message' => 'Incorrect API key provided.']], 401)]);
        $this->expectException(RequestException::class);
        try {
            app(OpenAiProvider::class)->chat($this->request());
        } finally {
            Http::assertSentCount(1);
        }
    }

    public function test_gemini_response_is_normalized(): void
    {
        config(['services.gemini' => ['api_key' => 'test', 'base_url' => 'https://gemini.test/v1beta']]);
        Http::fake(['gemini.test/*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => 'Gemini reply']]], 'finishReason' => 'STOP']], 'usageMetadata' => ['promptTokenCount' => 8, 'candidatesTokenCount' => 3]])]);
        $result = app(GeminiProvider::class)->chat($this->request());
        $this->assertSame('Gemini reply', $result->text);
        $this->assertSame(3, $result->outputTokens);
    }

    public function test_ollama_response_is_normalized(): void
    {
        config(['services.ollama' => ['base_url' => 'http://ollama.test', 'timeout' => 5]]);
        Http::fake(['ollama.test/*' => Http::response(['message' => ['content' => 'Ollama reply'], 'prompt_eval_count' => 7, 'eval_count' => 2, 'done_reason' => 'stop'])]);
        $result = app(OllamaProvider::class)->chat($this->request());
        $this->assertSame('Ollama reply', $result->text);
        $this->assertSame(7, $result->inputTokens);
    }

    public function test_evolution_gateway_uses_api_key_and_expected_payload(): void
    {
        config(['services.evolution' => ['enabled' => true, 'base_url' => 'https://evolution.test', 'api_key' => 'secret', 'delay_ms' => 0]]);
        Http::fake(['evolution.test/*' => Http::response(['key' => ['id' => 'message-1']])]);
        $response = app(EvolutionApiGateway::class)->sendText('instance-one', '919999999999', 'Hello');
        $this->assertSame('message-1', data_get($response, 'key.id'));
        Http::assertSent(fn ($request) => $request->hasHeader('apikey', 'secret') && $request['number'] === '919999999999' && $request['text'] === 'Hello');
    }

    public function test_evolution_gateway_sends_generated_sample_as_image_media(): void
    {
        config(['services.evolution' => ['enabled' => true, 'base_url' => 'https://evolution.test', 'api_key' => 'secret', 'delay_ms' => 0]]);
        Http::fake(['evolution.test/*' => Http::response(['key' => ['id' => 'image-1']])]);

        $response = app(EvolutionApiGateway::class)->sendImage('instance-one', '919999999999', 'https://replica.test/sample.png', 'Concept sample');

        $this->assertSame('image-1', data_get($response, 'key.id'));
        Http::assertSent(fn ($request) => $request['mediatype'] === 'image'
            && $request['media'] === 'https://replica.test/sample.png'
            && $request['caption'] === 'Concept sample');
    }

    public function test_openai_vision_message_uses_responses_image_payload(): void
    {
        config(['services.openai' => ['api_key' => 'test', 'base_url' => 'https://openai.test/v1']]);
        Http::fake(['openai.test/*' => Http::response(['id' => 'resp_vision', 'output_text' => 'The image matches your engraving request.', 'usage' => ['input_tokens' => 20, 'output_tokens' => 8]])]);
        app(OpenAiProvider::class)->chat(new ChatRequest('gpt-vision', 'Use chat context.', [[
            'role' => 'user',
            'content' => [
                ['type' => 'text', 'text' => 'Customer attached this image.'],
                ['type' => 'image', 'mime_type' => 'image/jpeg', 'data' => 'aW1hZ2U='],
            ],
        ]]));

        Http::assertSent(fn ($request) => data_get($request->data(), 'input.0.content.1.type') === 'input_image'
            && data_get($request->data(), 'input.0.content.1.image_url') === 'data:image/jpeg;base64,aW1hZ2U=');
    }

    public function test_gemini_vision_message_uses_inline_data_payload(): void
    {
        config(['services.gemini' => ['api_key' => 'test', 'base_url' => 'https://gemini.test/v1beta']]);
        Http::fake(['gemini.test/*' => Http::response(['candidates' => [['content' => ['parts' => [['text' => 'Relevant image response']]], 'finishReason' => 'STOP']], 'usageMetadata' => []])]);
        app(GeminiProvider::class)->chat(new ChatRequest('gemini-vision', 'Use chat context.', [[
            'role' => 'user',
            'content' => [
                ['type' => 'text', 'text' => 'Customer attached this image.'],
                ['type' => 'image', 'mime_type' => 'image/png', 'data' => 'cG5n'],
            ],
        ]]));

        Http::assertSent(fn ($request) => data_get($request->data(), 'contents.0.parts.1.inline_data.mime_type') === 'image/png'
            && data_get($request->data(), 'contents.0.parts.1.inline_data.data') === 'cG5n');
    }
}
