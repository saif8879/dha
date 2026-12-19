<?php

namespace Tests\Unit;

use App\Models\AiModel;
use App\Services\AI\Image\ApimartImageProviderAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ApimartImageProviderAdapterTest extends TestCase
{
    use RefreshDatabase;

    private function fakeApimart(): void
    {
        config()->set('services.apimart.base_url', 'https://api.apimart.ai');
        config()->set('services.apimart.image_poll_interval_ms', 0);
        Http::fake([
            'https://api.apimart.ai/v1/images/generations' => Http::response(['code' => 200, 'data' => [['status' => 'submitted', 'task_id' => 'image-task-1']]]),
            'https://api.apimart.ai/v1/tasks/image-task-1*' => Http::response(['code' => 200, 'data' => ['status' => 'completed', 'result' => ['images' => [['url' => ['https://cdn.apimart.test/output.png']]]]]]),
            'https://cdn.apimart.test/output.png' => Http::response('image-bytes', 200, ['Content-Type' => 'image/png']),
        ]);
    }

    public function test_it_uses_the_selected_models_own_key_and_polls_the_async_task(): void
    {
        $this->fakeApimart();
        config()->set('services.apimart.image_keys.chatgpt25', 'chatgpt-25-secret');
        $model = AiModel::with('provider')->where('code', 'gpt-image-2-official')->firstOrFail();

        [$bytes, $mime, $metadata] = app(ApimartImageProviderAdapter::class)->generate($model, 'Premium product campaign', '16:9');

        $this->assertSame('image-bytes', $bytes);
        $this->assertSame('image/png', $mime);
        $this->assertSame('image-task-1', $metadata['provider_task_id']);
        Http::assertSent(function (Request $request): bool {
            return $request->url() === 'https://api.apimart.ai/v1/images/generations'
                && $request->hasHeader('Authorization', 'Bearer chatgpt-25-secret')
                && $request['model'] === 'gpt-image-2-official'
                && $request['size'] === '16:9';
        });
    }

    public function test_new_models_use_their_own_keys_and_muse_sends_aspect_ratio(): void
    {
        $this->fakeApimart();
        config()->set('services.apimart.key', null);
        config()->set('services.apimart.image_keys', ['chatgpt26' => 'gpt26-secret', 'nano_banana_3' => 'nb3-secret', 'muse_image_2' => 'muse-secret']);
        $adapter = app(ApimartImageProviderAdapter::class);
        $model = fn (string $code) => AiModel::with('provider')->where('code', $code)->firstOrFail();

        foreach (['gpt-image-2.6-flare', 'gemini-nano-banana-3', 'muse-image-2-ext'] as $code) {
            $this->assertTrue($adapter->configured($model($code)), $code);
            $adapter->generate($model($code), 'Premium product campaign', '9:16');
        }
        $this->assertFalse($adapter->configured($model('gpt-image-2')), 'A model without its own key or the shared key stays unavailable.');

        $sent = fn (string $apiModel, string $key) => Http::assertSent(fn (Request $request) => $request->url() === 'https://api.apimart.ai/v1/images/generations'
            && $request['model'] === $apiModel && $request->hasHeader('Authorization', 'Bearer '.$key));
        $sent('gpt-image-2.6-flare', 'gpt26-secret');
        $sent('gemini-nano-banana-3', 'nb3-secret');
        $sent('muse-image-2-ext', 'muse-secret');
        Http::assertSent(fn (Request $request) => $request->method() === 'POST' && $request['model'] === 'gpt-image-2.6-flare' && $request['size'] === '9:16' && $request['quality'] === 'high');
        Http::assertSent(fn (Request $request) => $request->method() === 'POST' && $request['model'] === 'muse-image-2-ext' && $request['aspect_ratio'] === '9:16' && ! isset($request['size']));
    }
}
