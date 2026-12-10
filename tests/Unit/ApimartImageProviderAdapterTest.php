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

    public function test_it_uses_the_selected_models_own_key_and_polls_the_async_task(): void
    {
        config()->set('services.apimart.base_url', 'https://api.apimart.ai');
        config()->set('services.apimart.image_keys.chatgpt25', 'chatgpt-25-secret');
        config()->set('services.apimart.image_poll_interval_ms', 0);
        Http::fake([
            'https://api.apimart.ai/v1/images/generations' => Http::response(['code' => 200, 'data' => [['status' => 'submitted', 'task_id' => 'image-task-1']]]),
            'https://api.apimart.ai/v1/tasks/image-task-1*' => Http::response(['code' => 200, 'data' => ['status' => 'completed', 'result' => ['images' => [['url' => ['https://cdn.apimart.test/output.png']]]]]]),
            'https://cdn.apimart.test/output.png' => Http::response('image-bytes', 200, ['Content-Type' => 'image/png']),
        ]);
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
}
