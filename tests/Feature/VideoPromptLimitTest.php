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

class VideoPromptLimitTest extends TestCase
{
    use RefreshDatabase;

    public function test_twenty_thousand_characters_reach_video_service_unchanged_and_longer_input_is_rejected(): void
    {
        $this->seed(DatabaseSeeder::class);
        Http::preventStrayRequests();
        Sanctum::actingAs(User::factory()->create(['public_id' => (string) Str::ulid(), 'status' => 'active']));
        $business = $this->postJson('/api/v1/businesses', ['name' => 'Long video prompts', 'category_public_id' => DB::table('business_categories')->value('public_id'), 'language_code' => 'en'])->assertCreated()->json('data.public_id');
        $this->mock(MediaTrainingGateService::class)->shouldReceive('ensureEligible')->twice();
        $videos = $this->mock(MarketingVideoService::class);
        $prompts = [str_repeat('A', 20000), str_repeat('अ', 20000)];
        foreach ($prompts as $prompt) {
            $videos->shouldReceive('start')->once()->withArgs(fn ($b, $u, $input) => $input['prompt'] === $prompt)->andReturn(['status' => 'processing', 'asset_id' => 'test-only']);
        }
        $base = ['model_id' => DB::table('ai_models')->where('model_type', 'video')->value('id'), 'aspect_ratio' => '16:9'];
        foreach ($prompts as $prompt) {
            $this->postJson('/api/v1/businesses/'.$business.'/videos/generate', $base + ['prompt' => $prompt])->assertStatus(202);
        }
        $response = $this->postJson('/api/v1/businesses/'.$business.'/videos/generate', $base + ['prompt' => str_repeat('A', 20001)])->assertStatus(422);
        $this->assertStringContainsString('prompt', $response->getContent());
        Http::assertNothingSent();
    }
}
