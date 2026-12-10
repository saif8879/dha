<?php

namespace Tests\Feature;

use App\Models\AiGeneration;
use App\Models\AiModel;
use App\Models\Business;
use App\Models\ContentProject;
use App\Models\ContentPrompt;
use App\Models\CreditWallet;
use App\Models\GeneratedAsset;
use App\Models\User;
use App\Services\AI\MarketingVideoService;
use App\Services\AI\Video\VideoOutputVerifier;
use App\Services\AI\Video\VideoProviderAdapter;
use App\Services\AI\Video\VideoProviderManager;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Mockery;
use Tests\TestCase;

class VideoRequestControlsTest extends TestCase
{
    use RefreshDatabase;

    private Business $business;

    private User $user;

    private AiModel $model;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        Queue::fake();
        Http::preventStrayRequests();
        Storage::fake('public');
        $this->user = User::factory()->create(['public_id' => (string) Str::ulid()]);
        $this->business = Business::create(['public_id' => (string) Str::ulid(), 'owner_user_id' => $this->user->id,
            'category_id' => DB::table('business_categories')->value('id'), 'name' => 'Video Controls', 'slug' => 'video-controls',
            'default_language_id' => DB::table('languages')->value('id'), 'timezone' => 'Asia/Kolkata', 'date_format' => 'd-m-Y', 'status' => 'active']);
        CreditWallet::create(['business_id' => $this->business->id, 'balance' => 100, 'reserved_balance' => 0,
            'lifetime_purchased' => 100, 'lifetime_consumed' => 0, 'version' => 1]);
        $this->model = AiModel::where('code', 'gemini-omni-1.1-flash-ext')->firstOrFail();
        config(['services.apimart.keys.omni' => 'test-key']);
    }

    public function test_unsupported_duration_and_ratio_are_rejected_before_provider_submission(): void
    {
        foreach ([['duration_seconds' => 5], ['aspect_ratio' => '1:1']] as $override) {
            try {
                app(MarketingVideoService::class)->start($this->business, $this->user, array_merge($this->input(), $override));
                $this->fail('Unsupported settings must not reach the provider.');
            } catch (ValidationException $error) {
                $this->assertArrayHasKey(array_key_first($override), $error->errors());
            }
        }
        $this->assertSame(0, DB::table('ai_generations')->where('business_id', $this->business->id)->count());
        $this->assertSame(100, (int) CreditWallet::where('business_id', $this->business->id)->value('balance'));
        Http::assertNothingSent();
    }

    public function test_configuration_uses_real_model_limits_and_keeps_the_same_key_slot(): void
    {
        $config = app(MarketingVideoService::class)->configuration($this->business);
        $model = collect($config['models'])->firstWhere('id', $this->model->id);
        $this->assertSame('Omni Flash 1.1 Ext', $model['name']);
        $this->assertSame('gemini-omni-1.1-flash-ext', $model['code']);
        $this->assertSame([4, 6, 8, 10], $model['capabilities']['durations']);
        $this->assertSame(['16:9', '9:16'], $model['capabilities']['ratios']);
        $this->assertSame('from_prompt', $model['capabilities']['camera_motions'][0]);
        $this->assertSame('omni', data_get($this->model->settings, 'credential_key'));
    }

    public function test_product_and_ambassador_are_both_sent_and_prompt_is_unchanged(): void
    {
        $this->model = AiModel::where('code', 'seedance-2.5')->firstOrFail();
        Storage::disk('public')->put('product.png', 'product-bytes');
        Storage::disk('public')->put('ambassador.png', 'ambassador-bytes');
        $project = ContentProject::create(['public_id' => (string) Str::ulid(),
            'business_id' => $this->business->id, 'created_by' => $this->user->id, 'status' => 'completed']);
        $generation = AiGeneration::create(['public_id' => (string) Str::ulid(),
            'business_id' => $this->business->id, 'user_id' => $this->user->id,
            'provider_id' => $this->model->provider_id, 'model_id' => $this->model->id,
            'generation_type' => 'image', 'status' => 'completed']);
        $contentPrompt = ContentPrompt::create(['content_project_id' => $project->id,
            'prompt' => 'Product', 'created_by' => $this->user->id]);
        $source = GeneratedAsset::create(['public_id' => (string) Str::ulid(), 'business_id' => $this->business->id,
            'content_project_id' => $project->id,
            'content_prompt_id' => $contentPrompt->id, 'provider_id' => $this->model->provider_id,
            'model_id' => $this->model->id, 'ai_generation_id' => $generation->id,
            'asset_type' => 'image', 'status' => 'ready', 'file_path' => 'product.png', 'mime_type' => 'image/png']);
        $ambassador = DB::table('brand_ambassadors')->insertGetId(['public_id' => (string) Str::ulid(),
            'name' => 'Test Ambassador', 'image_url' => '/storage/ambassador.png', 'appearance_prompt' => 'A spokesperson',
            'monthly_credits' => 1, 'created_at' => now(), 'updated_at' => now()]);
        DB::table('brand_ambassador_subscriptions')->insert(['business_id' => $this->business->id,
            'public_id' => (string) Str::ulid(), 'monthly_credits' => 1, 'current_period_start' => now(),
            'brand_ambassador_id' => $ambassador, 'status' => 'active', 'current_period_end' => now()->addMonth(),
            'created_at' => now(), 'updated_at' => now()]);
        $prompt = "  A product film.\nKeep my prompt exactly.  ";
        $provider = Mockery::mock(VideoProviderAdapter::class);
        $provider->shouldReceive('start')->once()->withArgs(function ($model, $instance, $parameters) use ($prompt) {
            $this->assertSame($prompt, $instance['prompt']);
            $this->assertArrayNotHasKey('image', $instance);
            $this->assertCount(2, $instance['referenceImages']);
            $this->assertSame('product-bytes', base64_decode($instance['referenceImages'][0]['image']['bytesBase64Encoded']));
            $this->assertSame('ambassador-bytes', base64_decode($instance['referenceImages'][1]['image']['bytesBase64Encoded']));
            $this->assertSame('any_frame', $parameters['inputMode']);
            $this->assertTrue($parameters['generateAudio']);
            $this->assertSame('9:16', $parameters['aspectRatio']);

            return true;
        })->andReturn(['operation' => 'mock-task']);
        $manager = Mockery::mock(VideoProviderManager::class);
        $manager->shouldReceive('configured')->andReturn(true);
        $manager->shouldReceive('adapter')->once()->andReturn($provider);
        $this->app->instance(VideoProviderManager::class, $manager);
        $verifier = Mockery::mock(VideoOutputVerifier::class);
        $verifier->shouldReceive('assertAvailable')->once()->with(true);
        $this->app->instance(VideoOutputVerifier::class, $verifier);
        $result = app(MarketingVideoService::class)->start($this->business, $this->user,
            array_merge($this->input(), ['prompt' => $prompt, 'source_asset_id' => $source->public_id,
                'use_brand_ambassador' => true, 'brand_ambassador_id' => $ambassador]));
        $this->assertSame('Seedance 2.5', $result['model_name']);
        $this->assertSame('720p', $result['resolution']);
        $this->assertSame($prompt, $result['prompt']);
        $this->assertSame('from_prompt', DB::table('content_prompts')->where('prompt', $prompt)->value('parameters->camera_motion'));
    }

    public function test_documented_durations_and_qualities_reach_apimart_without_rewriting(): void
    {
        config(['services.apimart.keys.seedance25' => 'seedance-key', 'services.apimart.base_url' => 'https://api.apimart.test']);
        $this->mock(VideoOutputVerifier::class)->shouldReceive('assertAvailable');
        Http::fake(['https://api.apimart.test/v1/videos/generations' => Http::response(['data' => [['task_id' => 'contract-task']]])]);
        $prompt = "  Product launch.\nCamera: slow orbit.  ";
        foreach (['gemini-omni-1.1-flash-ext' => [4, 6, 8, 10], 'seedance-2.5' => array_merge(range(4, 30), [-1])] as $code => $durations) {
            $this->model = AiModel::where('code', $code)->firstOrFail();
            foreach ($durations as $duration) {
                foreach ($this->model->settings['resolutions'] as $quality) {
                    $input = array_merge($this->input(), ['prompt' => $prompt, 'duration_seconds' => $duration, 'resolution' => $quality, 'generate_audio' => false]);
                    $result = app(MarketingVideoService::class)->start($this->business, $this->user, $input);
                    $this->assertSame($prompt, $result['prompt']);
                    Http::assertSent(fn ($r) => $r['model'] === $code && $r['duration'] === $duration && $r['resolution'] === $quality
                        && $r['prompt'] === $prompt && $r[$code === 'seedance-2.5' ? 'size' : 'aspect_ratio'] === '9:16'
                        && $r->hasHeader('Authorization', 'Bearer '.($code === 'seedance-2.5' ? 'seedance-key' : 'test-key'))
                        && ($code !== 'seedance-2.5' || $r['generate_audio'] === false));
                }
            }
        }
        $this->assertSame(100, (int) CreditWallet::where('business_id', $this->business->id)->value('balance'));
    }

    public function test_seedance_rejects_4k_and_unsupported_camera_parameters_before_submission(): void
    {
        $this->model = AiModel::where('code', 'seedance-2.5')->firstOrFail();
        config(['services.apimart.keys.seedance25' => 'test-key']);
        foreach ([['duration_seconds' => 3], ['duration_seconds' => 31], ['camera_motion' => '360_orbit']] as $override) {
            try {
                app(MarketingVideoService::class)->start($this->business, $this->user, array_merge($this->input(), $override));
                $this->fail('Invalid provider control must be rejected');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey(array_key_first($override), $e->errors());
            }
        }
        try {
            app(MarketingVideoService::class)->start($this->business, $this->user, array_merge($this->input(), ['resolution' => '4k']));
            $this->fail('Seedance does not support 4k');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('resolution', $e->getMessage());
        }
        Http::assertNothingSent();
    }

    private function input(): array
    {
        return ['prompt' => 'Create a product film', 'model_id' => $this->model->id,
            'aspect_ratio' => '9:16', 'resolution' => '720p', 'duration_seconds' => 8];
    }
}
