<?php

namespace Tests\Feature;

use App\Models\AiModel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ApimartImageModelConfigurationTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_activates_the_five_requested_model_scoped_image_options(): void
    {
        $providerId = DB::table('ai_providers')->where('code', 'apimart')->value('id');
        $models = AiModel::where('provider_id', $providerId)->where('model_type', 'image')->where('is_active', true)
            ->orderBy('id')->get();

        $this->assertCount(5, $models);
        $this->assertSame('seedream-5-0-pro', $models->firstWhere('name', 'Seedream 5.0 Pro')->settings['api_model']);
        $this->assertEqualsCanonicalizing(
            ['ChatGPT 2.5', 'ChatGPT 2', 'Nano Banana Pro', 'Nano Banana 2', 'Seedream 5.0 Pro'],
            $models->pluck('name')->all()
        );
        $this->assertEqualsCanonicalizing(
            ['chatgpt25', 'chatgpt2', 'nano_banana_pro', 'nano_banana_2', 'seedream50pro'],
            $models->map(fn (AiModel $model) => data_get($model->settings, 'credential_key'))->all()
        );
        $this->assertSame(5, $models->map(fn (AiModel $model) => data_get($model->settings, 'credential_key'))->unique()->count());
        $this->assertSame(
            5,
            DB::table('credit_rate_cards')->where('provider_id', $providerId)
                ->where('feature_code', 'ai_image_generation')->where('is_active', '1')->count()
        );
        $this->assertSame(0, DB::table('ai_models')->where('model_type', 'image')->where('provider_id', '!=', $providerId)->where('is_active', true)->count());
    }
}
