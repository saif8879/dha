<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        foreach ([['openai', 'gpt-image-1', 'OpenAI GPT Image 1'], ['gemini', 'gemini-2.5-flash-image', 'Gemini 2.5 Flash Image']] as [$provider, $code, $name]) {
            $providerId = DB::table('ai_providers')->where('code', $provider)->value('id');
            if ($providerId) DB::table('ai_models')->updateOrInsert(['provider_id' => $providerId, 'code' => $code], ['name' => $name, 'model_type' => 'image', 'context_window' => 0, 'input_cost_units' => 0, 'output_cost_units' => 0, 'supports_tools' => 0, 'supports_vision' => 1, 'is_active' => 1, 'settings' => json_encode(['quality' => 'medium']), 'updated_at' => now(), 'created_at' => now()]);
        }
        foreach ([['ai_marketing_prompt', 2], ['ai_image_generation', 10]] as [$feature, $credits]) {
            DB::table('credit_rate_cards')->updateOrInsert(['feature_code' => $feature, 'provider_id' => null, 'model_id' => null], ['unit_type' => 'generation', 'unit_size' => 1, 'credits_per_unit' => $credits, 'minimum_credits' => $credits, 'effective_from' => now(), 'is_active' => '1', 'updated_at' => now(), 'created_at' => now()]);
        }
    }
    public function down(): void { DB::table('credit_rate_cards')->whereIn('feature_code', ['ai_marketing_prompt', 'ai_image_generation'])->delete(); }
};
