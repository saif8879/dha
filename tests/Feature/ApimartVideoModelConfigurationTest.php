<?php

namespace Tests\Feature;

use App\Models\AiModel;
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

        $this->assertCount(2, $models);
        $this->assertEqualsCanonicalizing(
            ['gemini-omni-1.1-flash-ext', 'seedance-2.5'],
            $models->pluck('code')->all()
        );
        $this->assertEqualsCanonicalizing(
            ['omni', 'seedance25'],
            $models->map(fn (AiModel $model) => data_get($model->settings, 'credential_key'))->all()
        );
        $this->assertSame([4, 6, 8, 10], data_get($models->firstWhere('code', 'gemini-omni-1.1-flash-ext')->settings, 'durations'));
        $seedance = $models->firstWhere('code', 'seedance-2.5');
        $this->assertSame(range(4, 30), $seedance->settings['durations']);
        $this->assertTrue($seedance->settings['auto_duration']);
        $this->assertSame(['480p', '720p', '1080p'], $seedance->settings['resolutions']);
        $this->assertSame('veo3.1-fast', AiModel::where('code', 'veo3.1-fast')->first()->settings['api_model']);
        $this->assertSame(
            2,
            DB::table('credit_rate_cards')->where('provider_id', $providerId)
                ->where('feature_code', 'ai_video_generation')->where('is_active', '1')->count()
        );
        $this->assertSame(
            5,
            DB::table('ai_models')->where('provider_id', $providerId)->where('model_type', 'video')->where('is_active', false)->count()
        );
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
