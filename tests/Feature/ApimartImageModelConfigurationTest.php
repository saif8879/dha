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

        // Only the current models are on: ChatGPT 2, Nano Banana Pro and Seedream 5.0 Pro were retired (kept in the table, switched off).
        $this->assertCount(5, $models);
        // ChatGPT 2.5 stays first, so it stays the default image model.
        $this->assertSame(['ChatGPT 2.5', 'ChatGPT 2.6', 'Nano Banana 2', 'Nano Banana 3', 'Meta Muse Image 2'], $models->pluck('name')->all());
        $this->assertSame(
            ['gpt-image-2-official', 'gpt-image-2.6-flare', 'gemini-3.1-flash-image-preview', 'gemini-nano-banana-3', 'muse-image-2-ext'],
            $models->map(fn (AiModel $model) => data_get($model->settings, 'api_model'))->all()
        );
        $this->assertSame(5, $models->map(fn (AiModel $model) => data_get($model->settings, 'credential_key'))->unique()->count());
        $retired = AiModel::where('provider_id', $providerId)->whereIn('code', ['gpt-image-2', 'gemini-3-pro-image-preview', 'doubao-seedream-5-0-lite'])->get();
        $this->assertCount(3, $retired);
        $this->assertSame([false], $retired->pluck('is_active')->map(fn ($active) => (bool) $active)->unique()->values()->all());
        $rates = DB::table('credit_rate_cards')->where('provider_id', $providerId)
            ->where('feature_code', 'ai_image_generation')->where('is_active', '1')->get();
        $this->assertCount(5, $rates);
        $this->assertSame(0, $rates->whereIn('model_id', $retired->pluck('id'))->count(), 'retired models have no open price row');
        // Every image model costs the standard AI image price.
        $this->assertSame([8], $rates->pluck('credits_per_unit')->map(fn ($credits) => (int) $credits)->unique()->values()->all());
        $this->assertSame(0, DB::table('ai_models')->where('model_type', 'image')->where('provider_id', '!=', $providerId)->where('is_active', true)->count());
    }
}
