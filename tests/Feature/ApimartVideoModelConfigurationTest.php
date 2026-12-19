<?php

namespace Tests\Feature;

use App\Models\AiModel;
use App\Services\AI\MarketingVideoService;
use App\Services\AI\Video\ApimartVideoProviderAdapter;
use Illuminate\Support\Facades\Http;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ApimartVideoModelConfigurationTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_requested_apimart_video_options_are_active(): void
    {
        $providerId = DB::table('ai_providers')->where('code', 'apimart')->value('id');
        $models = AiModel::where('provider_id', $providerId)->where('model_type', 'video')->where('is_active', true)->get();

        $this->assertCount(13, $models);
        $this->assertEqualsCanonicalizing(
            [
                'seedance-2.5', 'seedance-2-5-flash', 'seedance-2.0', 'gemini-omni-1.2-flash-ext',
                'veo3.1-fast-official', 'kling-v3-omni', 'kling-v4', 'grok-imagine-1.5-video-apimart',
                'MiniMax-Hailuo-2.3', 'wan3.0-video', 'pixverse-v7', 'viduq4-preview', 'muse-video-2-ext',
            ],
            $models->pluck('code')->all()
        );
        $this->assertEqualsCanonicalizing(
            ['omni', 'seedance25', 'seedance25flash', 'seedance20', 'veo', 'kling', 'kling4', 'grok', 'minimax', 'wan', 'pixverse', 'vidu', 'muse'],
            $models->map(fn (AiModel $model) => data_get($model->settings, 'credential_key'))->all()
        );
        $this->assertSame(range(4, 10), data_get($models->firstWhere('code', 'gemini-omni-1.2-flash-ext')->settings, 'durations'));
        $seedance = $models->firstWhere('code', 'seedance-2.5');
        $this->assertSame(range(4, 30), $seedance->settings['durations']);
        $this->assertTrue($seedance->settings['auto_duration']);
        $this->assertSame(['480p', '720p', '1080p'], $seedance->settings['resolutions']);
        $this->assertSame('veo3.1-fast', AiModel::where('code', 'veo3.1-fast')->first()->settings['api_model']);
        $this->assertSame(
            13,
            DB::table('credit_rate_cards')->where('provider_id', $providerId)
                ->where('feature_code', 'ai_video_generation')->where('is_active', '1')->count()
        );
        $this->assertSame(
            2,
            DB::table('ai_models')->where('provider_id', $providerId)->where('model_type', 'video')->where('is_active', false)->count()
        );
    }

    public function test_shared_key_exposes_all_options_and_routes_generation_and_polling(): void
    {
        config(['services.apimart.keys' => [], 'services.apimart.key' => 'shared-test',
            'services.apimart.base_url' => 'https://api.apimart.test', 'services.apimart.video_model' => 'seedance-2.5']);
        Http::preventStrayRequests();
        Http::fake([
            'https://api.apimart.test/v1/videos/generations' => Http::response(['data' => [['task_id' => 'job']]]),
            'https://api.apimart.test/v1/tasks/job*' => Http::response(['data' => ['status' => 'processing']]),
            'https://api.apimart.test/v1/videos/generations/job*' => Http::response(['data' => ['status' => 'completed', 'video_url' => 'https://cdn.test/movie.mp4']]),
        ]);
        $config = app(MarketingVideoService::class)->configuration((object) ['id' => 1]);
        $models = collect($config['models']);
        $this->assertCount(13, $models->where('available', true));
        $this->assertSame('seedance-2.5', $models->firstWhere('id', $config['default_model_id'])['code']);
        $muse = $models->firstWhere('code', 'muse-video-2-ext')['capabilities'];
        $this->assertSame(range(4, 30), $muse['durations']);
        $this->assertSame(['720p'], $muse['resolutions']);
        $this->assertSame(['standard', 'start_end', 'any_frame'], $muse['modes']);
        $this->assertSame(10, $muse['max_references']);
        $this->assertTrue($muse['native_audio']);
        $adapter = app(ApimartVideoProviderAdapter::class);
        foreach ($models as $option) {
            $model = AiModel::with('provider')->findOrFail($option['id']);
            $this->assertGreaterThan(0, $option['credits']);
            $adapter->start($model, ['prompt' => 'A quiet lake'], [
                'durationSeconds' => $option['capabilities']['durations'][0],
                'resolution' => $option['capabilities']['resolutions'][0], 'generateAudio' => false,
            ]);
            Http::assertSent(fn ($r) => ($r['model'] ?? null) === $model->code && $r->hasHeader('Authorization', 'Bearer shared-test'));
            $this->assertSame($model->code === 'kling-v4', $adapter->status($model, 'job')['done']);
        }
        Http::assertSent(fn ($r) => ($r['model'] ?? null) === 'wan3.0-video' && $r['resolution'] === '480P' && $r['audio'] === false);
        Http::assertSent(fn ($r) => ($r['model'] ?? null) === 'kling-v4' && ! isset($r['mode']) && ! isset($r['audio']));
        Http::assertSent(fn ($r) => ($r['model'] ?? null) === 'veo3.1-fast-official' && $r['generate_audio'] === false);
        Http::assertSentCount(26);
    }

    public function test_rollback_and_reapply_preserve_history_and_do_not_duplicate_active_rates(): void
    {
        $migration = require database_path('migrations/2026_12_15_130000_enable_apimart_media_models.php');
        $museMigration = require database_path('migrations/2026_12_19_120000_register_muse_video_model.php');
        $provider = DB::table('ai_providers')->where('code', 'apimart')->value('id');
        $active = fn () => AiModel::where('provider_id', $provider)->where('model_type', 'video')->where('is_active', true)->pluck('code');
        $museId = AiModel::where('provider_id', $provider)->where('code', 'muse-video-2-ext')->value('id');
        $museMigration->down();
        $this->assertFalse($active()->contains('muse-video-2-ext'));
        $this->assertNotNull(AiModel::find($museId));
        $migration->down();
        $this->assertEqualsCanonicalizing(['gemini-omni-1.1-flash-ext', 'seedance-2.5'], $active()->all());
        $migration->up();
        $migration->up();
        $museMigration->up();
        $museMigration->up();
        $this->assertCount(13, $active());
        $rates = DB::table('credit_rate_cards')->where('provider_id', $provider)
            ->where('feature_code', 'ai_video_generation')->where('is_active', '1')->pluck('model_id');
        $this->assertCount(13, $rates);
        $this->assertCount(13, $rates->unique());
        $this->assertTrue($rates->contains($museId));
    }

    public function test_web_video_generator_renders_controls_from_model_capabilities(): void
    {
        $view = file_get_contents(resource_path('views/admin/ai-content/video-generation.blade.php'));
        $controller = file_get_contents(app_path('Http/Controllers/Web/BusinessAdmin/VideoGenerationController.php'));

        $this->assertIsString($view);
        $this->assertStringContainsString('duration_by_resolution', $view);
        $this->assertStringContainsString('capabilities.resolutions', $view);
        $this->assertStringContainsString('capabilities.modes', $view);
        $this->assertStringContainsString('capabilities.audio===true', $view);
        $this->assertStringContainsString("'adaptive'", $controller);
        $this->assertStringContainsString("duration_seconds' => 'nullable|integer|in:-1,4,5", $controller);
    }
}
