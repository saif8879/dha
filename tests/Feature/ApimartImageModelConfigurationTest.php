<?php

namespace Tests\Feature;

use App\Models\AiModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ApimartImageModelConfigurationTest extends TestCase
{
    use RefreshDatabase;

    public function test_migrations_activate_the_requested_model_scoped_image_options(): void
    {
        $providerId = DB::table('ai_providers')->where('code', 'apimart')->value('id');
        $models = AiModel::where('provider_id', $providerId)->where('model_type', 'image')->where('is_active', true)
            ->get()->sortBy(fn (AiModel $model) => (int) data_get($model->settings, 'display_order'))->values();

        $this->assertCount(8, $models);
        $this->assertSame('seedream-5-0-pro', $models->firstWhere('name', 'Seedream 5.0 Pro')->settings['api_model']);
        // ChatGPT 2.5 stays first, so it stays the default image model.
        $this->assertSame(
            ['ChatGPT 2.5', 'ChatGPT 2.6', 'ChatGPT 2', 'Nano Banana Pro', 'Nano Banana 2', 'Nano Banana 3', 'Seedream 5.0 Pro', 'Meta Muse Image 2'],
            $models->pluck('name')->all()
        );
        $this->assertSame(
            ['gpt-image-2-official', 'gpt-image-2.6-flare', 'gpt-image-2', 'gemini-3-pro-image-preview', 'gemini-3.1-flash-image-preview', 'gemini-nano-banana-3', 'seedream-5-0-pro', 'muse-image-2-ext'],
            $models->map(fn (AiModel $model) => data_get($model->settings, 'api_model'))->all()
        );
        $this->assertSame(8, $models->map(fn (AiModel $model) => data_get($model->settings, 'credential_key'))->unique()->count());
        $rates = DB::table('credit_rate_cards')->where('provider_id', $providerId)
            ->where('feature_code', 'ai_image_generation')->where('is_active', '1')->get();
        $this->assertCount(8, $rates);
        // Every image model costs the standard AI image price.
        $this->assertSame([8], $rates->pluck('credits_per_unit')->map(fn ($credits) => (int) $credits)->unique()->values()->all());
        $this->assertSame(0, DB::table('ai_models')->where('model_type', 'image')->where('provider_id', '!=', $providerId)->where('is_active', true)->count());
    }
}
