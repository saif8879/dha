<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Fresh installs are populated by AiTrainingSeeder. Keeping this
        // migration data-only on established databases preserves deterministic
        // provider/model IDs used by the existing test and install fixtures.
        if (! DB::table('ai_providers')->exists()) return;
        DB::table('ai_providers')->updateOrInsert(['code' => 'xai'], [
            'name' => 'xAI Grok', 'provider_type' => 'cloud',
            'api_base_url' => 'https://api.x.ai/v1', 'is_active' => true,
            'settings' => json_encode([]), 'created_at' => now(), 'updated_at' => now(),
        ]);
        $providerId = DB::table('ai_providers')->where('code', 'xai')->value('id');
        DB::table('ai_models')->updateOrInsert(
            ['provider_id' => $providerId, 'code' => 'grok-imagine-image-2.0'],
            ['name' => 'Grok Imagine', 'model_type' => 'image', 'context_window' => 0,
                'input_cost_units' => 0, 'output_cost_units' => 0, 'supports_tools' => false,
                'supports_vision' => true, 'is_active' => true,
                'settings' => json_encode(['quality' => 'premium']), 'created_at' => now(), 'updated_at' => now()]
        );
        $modelId = DB::table('ai_models')->where('provider_id', $providerId)->where('code', 'grok-imagine-image-2.0')->value('id');
        DB::table('credit_rate_cards')->updateOrInsert(
            ['feature_code' => 'ai_image_generation', 'provider_id' => null, 'model_id' => $modelId],
            ['unit_type' => 'generation', 'unit_size' => 1, 'credits_per_unit' => 10,
                'minimum_credits' => 10, 'effective_from' => now(), 'is_active' => true,
                'created_at' => now(), 'updated_at' => now()]
        );
    }

    public function down(): void
    {
        $providerId = DB::table('ai_providers')->where('code', 'xai')->value('id');
        if (! $providerId) return;
        $modelIds = DB::table('ai_models')->where('provider_id', $providerId)->pluck('id');
        DB::table('credit_rate_cards')->whereIn('model_id', $modelIds)->delete();
        DB::table('ai_models')->whereIn('id', $modelIds)->delete();
        DB::table('ai_providers')->where('id', $providerId)->delete();
    }
};
