<?php

namespace Tests\Feature;

use App\Models\{AiGeneration, AiModel, Business, ContentProject, ContentPrompt, CreditWallet, GeneratedAsset, User};
use App\Services\AI\MarketingVideoService;
use App\Services\AI\Video\{MarketingVideoPostProcessor, VideoProviderAdapter, VideoProviderManager};
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Support\Str;
use Mockery;
use Tests\TestCase;

class OriginalVideoOutputTest extends TestCase
{
    use RefreshDatabase;

    public function test_finalization_preserves_exact_provider_bytes_for_playback_and_download(): void
    {
        $this->seed(DatabaseSeeder::class);
        Storage::fake('public');
        config(['services.video_post_processing.enabled' => true]);
        $this->app->bind(MarketingVideoPostProcessor::class, fn () => throw new \LogicException('Original video must not resolve a post-processor.'));
        $user = User::factory()->create(['public_id' => (string) Str::ulid()]);
        $business = Business::create(['public_id' => (string) Str::ulid(), 'owner_user_id' => $user->id,
            'category_id' => DB::table('business_categories')->value('id'), 'name' => 'Original Video', 'slug' => 'original-video',
            'default_language_id' => DB::table('languages')->value('id'), 'timezone' => 'Asia/Kolkata', 'date_format' => 'd-m-Y', 'status' => 'active', 'logo_path' => 'logo.png']);
        CreditWallet::create(['business_id' => $business->id, 'balance' => 100, 'reserved_balance' => 0, 'lifetime_purchased' => 100, 'lifetime_consumed' => 0, 'version' => 1]);
        $model = AiModel::firstOrFail();
        $project = ContentProject::create(['public_id' => (string) Str::ulid(), 'business_id' => $business->id, 'created_by' => $user->id, 'status' => 'processing']);
        $prompt = ContentPrompt::create(['content_project_id' => $project->id, 'prompt' => 'Keep this original.', 'created_by' => $user->id, 'parameters' => ['generate_audio' => true]]);
        $generation = AiGeneration::create(['public_id' => (string) Str::ulid(), 'business_id' => $business->id, 'user_id' => $user->id, 'provider_id' => $model->provider_id, 'model_id' => $model->id, 'generation_type' => 'marketing_video', 'status' => 'processing']);
        $asset = GeneratedAsset::create(['public_id' => (string) Str::ulid(), 'business_id' => $business->id, 'content_project_id' => $project->id,
            'content_prompt_id' => $prompt->id, 'provider_id' => $model->provider_id, 'model_id' => $model->id, 'ai_generation_id' => $generation->id,
            'asset_type' => 'video', 'status' => 'processing', 'metadata' => ['operation' => 'provider-task', 'credits' => 1]]);
        $bytes = "\0\0\0\x18ftypmp42\0provider-original-video-and-audio";
        $adapter = Mockery::mock(VideoProviderAdapter::class);
        $adapter->shouldReceive('status')->once()->andReturn(['done' => true, 'error' => null, 'video_url' => 'https://provider.test/original.mp4']);
        $adapter->shouldReceive('download')->once()->andReturn($bytes);
        $manager = Mockery::mock(VideoProviderManager::class);
        $manager->shouldReceive('adapter')->once()->andReturn($adapter);
        $this->app->instance(VideoProviderManager::class, $manager);

        $service = app(MarketingVideoService::class);
        $this->assertSame([], $service->list($business));
        $pending = $service->list($business, null, true);
        $this->assertCount(1, $pending);
        $this->assertSame('processing', $pending[0]['status']);
        $this->assertNull($pending[0]['video_url']);
        $this->assertSame('Keep this original.', $pending[0]['prompt']);
        $result = $service->status($business, $user, $asset->public_id);
        $asset->refresh();
        $this->assertSame($bytes, Storage::disk('public')->get($asset->file_path));
        $this->assertSame(hash('sha256', $bytes), $asset->metadata['original_sha256']);
        $this->assertTrue($asset->metadata['original_preserved']);
        $this->assertFalse($asset->metadata['branding_applied']);
        $this->assertFalse($asset->metadata['fallback_audio_applied']);
        $this->assertSame(strlen($bytes), (int) $asset->file_size);
        $this->assertSame($result['video_url'], $service->list($business)[0]['video_url']);
        $this->assertSame('ready', $service->list($business, null, true)[0]['status']);
        $this->assertSame($result['video_url'], $service->status($business, $user, $asset->public_id)['video_url']);
        $this->assertSame(99, (int) CreditWallet::where('business_id', $business->id)->value('balance'));
    }
}
