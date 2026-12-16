<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AI\MarketingVideoService;
use App\Services\AI\MediaTrainingGateService;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Seedance start/end frames work only with Adaptive. "Adaptive" must be accepted however it was
 * typed or saved, and every Seedance model must offer it, or people are told to pick an option
 * they already picked.
 */
class SeedanceAdaptiveRatioTest extends TestCase
{
    use RefreshDatabase;

    public function test_ratio_values_are_compared_the_way_requests_send_them(): void
    {
        $this->assertSame('adaptive', MarketingVideoService::ratio(' Adaptive '));
        $this->assertSame('adaptive', MarketingVideoService::ratio('ADAPTIVE'));
        $this->assertSame('16:9', MarketingVideoService::ratio(' 16:9'));
        $this->assertSame('', MarketingVideoService::ratio(['adaptive']));
        $this->assertSame('', MarketingVideoService::ratio(null));
    }

    public function test_seedance_models_always_offer_adaptive_spelled_in_lower_case(): void
    {
        config(['services.apimart.keys' => [], 'services.apimart.key' => 'shared-test', 'services.apimart.base_url' => 'https://api.apimart.test']);
        $this->setRatios('seedance-2.5', ['16:9', ' Adaptive ', '9:16', '16:9']);
        $this->setRatios('seedance-2.0', ['16:9', '9:16']);

        $models = collect(app(MarketingVideoService::class)->configuration((object) ['id' => 1])['models'])->keyBy('code');

        $this->assertSame(['16:9', 'adaptive', '9:16'], $models['seedance-2.5']['capabilities']['ratios']);
        $this->assertSame(['16:9', '9:16', 'adaptive'], $models['seedance-2.0']['capabilities']['ratios']);
        $this->assertTrue($models['seedance-2.5']['capabilities']['frames_need_adaptive']);
        $this->assertTrue($models['seedance-2-5-flash']['capabilities']['frames_need_adaptive']);
        foreach (['kling-v4', 'wan3.0-video', 'pixverse-v7', 'viduq4-preview', 'veo3.1-fast-official'] as $code) {
            $this->assertFalse($models[$code]['capabilities']['frames_need_adaptive'], $code);
            $this->assertNotContains('adaptive', $models[$code]['capabilities']['ratios'], $code);
        }
    }

    public function test_api_accepts_adaptive_however_it_is_typed(): void
    {
        $this->seed(DatabaseSeeder::class);
        Http::preventStrayRequests();
        Sanctum::actingAs(User::factory()->create(['public_id' => (string) Str::ulid(), 'status' => 'active']));
        $business = $this->postJson('/api/v1/businesses', ['name' => 'Seedance frames', 'category_public_id' => DB::table('business_categories')->value('public_id'), 'language_code' => 'en'])->assertCreated()->json('data.public_id');
        $this->mock(MediaTrainingGateService::class)->shouldReceive('ensureEligible')->once();
        $this->mock(MarketingVideoService::class)->shouldReceive('start')->once()
            ->withArgs(fn ($b, $u, $input) => $input['aspect_ratio'] === 'adaptive')
            ->andReturn(['status' => 'processing', 'asset_id' => 'test-only']);

        $this->postJson('/api/v1/businesses/'.$business.'/videos/generate', [
            'prompt' => 'The bottle turns slowly on the counter.', 'aspect_ratio' => 'Adaptive ',
            'model_id' => DB::table('ai_models')->where('code', 'seedance-2.5')->value('id'),
        ])->assertStatus(202);
        Http::assertNothingSent();
    }

    public function test_platform_admin_ratios_are_saved_in_lower_case_and_unknown_ones_refused(): void
    {
        $this->seed(DatabaseSeeder::class);
        $admin = User::factory()->create(['public_id' => (string) Str::ulid(), 'status' => 'active']);
        $admin->forceFill(['platform_role' => 'super_admin'])->save();
        $model = DB::table('ai_models')->where('code', 'seedance-2.5')->first();
        $form = ['name' => $model->name, 'credits' => 50, 'reason' => 'Ratio spelling check for Seedance.', 'is_active' => 1,
            'duration_min' => 4, 'duration_max' => 15, 'max_references' => 3];

        $this->actingAs($admin)->patch(route('platform-admin.generation-control.models.update', $model->id), $form + ['ratios' => '16:9, Adaptive ,9:16,16:9'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(['16:9', 'adaptive', '9:16'], json_decode(DB::table('ai_models')->where('id', $model->id)->value('settings'), true)['ratios']);

        $this->actingAs($admin)->patch(route('platform-admin.generation-control.models.update', $model->id), $form + ['ratios' => '16:9,Square'])
            ->assertStatus(422);
        $this->assertSame(['16:9', 'adaptive', '9:16'], json_decode(DB::table('ai_models')->where('id', $model->id)->value('settings'), true)['ratios']);
    }

    public function test_every_screen_uses_the_server_rule_for_seedance_frames(): void
    {
        $controller = file_get_contents(app_path('Http/Controllers/Web/BusinessAdmin/VideoGenerationController.php'));
        $video = file_get_contents(resource_path('views/admin/ai-content/video-generation.blade.php'));
        $motion = file_get_contents(resource_path('views/admin/ai-content/motion-studio.blade.php'));

        $this->assertStringContainsString("\$caps['frames_need_adaptive']", $controller);
        $this->assertStringContainsString('MarketingVideoService::ratio(', $controller);
        foreach ([$video, $motion] as $page) {
            $this->assertStringContainsString('frames_need_adaptive', $page);
            $this->assertStringContainsString('syncFrameRatio', $page);
            $this->assertStringContainsString('Adaptive (image shape)', $page);
        }
        $this->assertStringNotContainsString('Seedance first frames require Adaptive', $video);
    }

    private function setRatios(string $code, array $ratios): void
    {
        $settings = json_decode((string) DB::table('ai_models')->where('code', $code)->value('settings'), true);
        $settings['ratios'] = $ratios;
        DB::table('ai_models')->where('code', $code)->update(['settings' => json_encode($settings)]);
    }
}
