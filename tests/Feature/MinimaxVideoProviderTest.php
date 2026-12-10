<?php

namespace Tests\Feature;

use App\Models\AiModel;
use App\Models\AiProvider;
use App\Services\AI\Video\MinimaxVideoProviderAdapter;
use App\Services\AI\Video\VideoProviderManager;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MinimaxVideoProviderTest extends TestCase
{
    private function model(): AiModel
    {
        return (new AiModel(['code' => 'MiniMax-Hailuo-2.3']))->setRelation('provider', new AiProvider(['code' => 'minimax']));
    }

    public function test_start_uses_minimax_contract_and_image_data_url(): void
    {
        config(['services.minimax.api_key' => 'test-key']);
        Http::preventStrayRequests();
        Http::fake(['api.minimax.io/*' => Http::response(['task_id' => '123', 'base_resp' => ['status_code' => 0]])]);
        $adapter = app(VideoProviderManager::class)->adapter($this->model());
        $this->assertInstanceOf(MinimaxVideoProviderAdapter::class, $adapter);
        $this->assertTrue($adapter->configured($this->model()));
        $result = $adapter->start($this->model(), ['prompt' => 'A cinematic scene', 'image' => ['mimeType' => 'image/png', 'bytesBase64Encoded' => 'YWJj']], ['durationSeconds' => 6, 'resolution' => '1080p']);
        $this->assertSame('123', $result['operation']);
        Http::assertSent(fn ($r) => $r->hasHeader('Authorization', 'Bearer test-key') && $r['resolution'] === '1080P' && $r['duration'] === 6 && $r['first_frame_image'] === 'data:image/png;base64,YWJj' && $r['prompt_optimizer'] === false);
    }

    public function test_polling_waits_then_resolves_file_and_downloads_without_key(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'api.minimax.io/v1/query/*' => Http::sequence()->push(['status' => 'Processing', 'base_resp' => ['status_code' => 0]])->push(['status' => 'Success', 'file_id' => '42', 'base_resp' => ['status_code' => 0]]),
            'api.minimax.io/v1/files/*' => Http::response(['file' => ['download_url' => 'https://cdn.example.com/video.mp4'], 'base_resp' => ['status_code' => 0]]),
            'cdn.example.com/*' => Http::response('video-bytes'),
        ]);
        $adapter = app(MinimaxVideoProviderAdapter::class);
        $this->assertFalse($adapter->status($this->model(), '123')['done']);
        $result = $adapter->status($this->model(), '123');
        $this->assertTrue($result['done']);
        $this->assertSame('video-bytes', $adapter->download($this->model(), $result['video_url']));
        Http::assertSent(fn ($r) => str_contains($r->url(), 'cdn.example.com') && ! $r->hasHeader('Authorization'));
    }

    public function test_provider_body_error_is_not_treated_as_success(): void
    {
        Http::fake(['*' => Http::response(['base_resp' => ['status_code' => 1008, 'status_msg' => 'secret provider detail']])]);
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('provider API balance is insufficient');
        app(MinimaxVideoProviderAdapter::class)->status($this->model(), '123');
    }

    public function test_insufficient_provider_balance_returns_actionable_api_error(): void
    {
        Http::fake(['*' => Http::response(['base_resp' => ['status_code' => 1008, 'status_msg' => 'secret-detail']])]);
        \Illuminate\Support\Facades\Route::get('/api/minimax-balance-test', fn () => app(MinimaxVideoProviderAdapter::class)->status($this->model(), '123'));
        $this->getJson('/api/minimax-balance-test')->assertStatus(503)
            ->assertSee('provider API balance is insufficient')->assertDontSee('secret-detail');
    }

    public function test_unsupported_duration_is_rejected_before_request(): void
    {
        Http::fake();
        try {
            app(MinimaxVideoProviderAdapter::class)->start($this->model(), ['prompt' => 'test'], ['durationSeconds' => 8, 'resolution' => '1080p']);
            $this->fail('Invalid duration accepted');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('6-second', $e->getMessage());
        }
        Http::assertNothingSent();
    }
}
