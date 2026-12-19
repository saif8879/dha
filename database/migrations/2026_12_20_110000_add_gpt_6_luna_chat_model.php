<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // GPT-6 Luna: OpenAI's low-cost chat model. Cost units are cents per million tokens, like the other rows
    // ($0.10 in, $0.50 out at the time of writing). Businesses pick it under AI Settings; AI Calling follows that choice.
    public function up(): void
    {
        $providerId = DB::table('ai_providers')->where('code', 'openai')->value('id');
        if (! $providerId) {
            return;
        }
        DB::table('ai_models')->updateOrInsert(
            ['provider_id' => $providerId, 'code' => 'gpt-6-luna'],
            ['name' => 'GPT-6 Luna', 'model_type' => 'chat', 'context_window' => 1050000, 'input_cost_units' => 10, 'output_cost_units' => 50,
                'supports_tools' => true, 'supports_vision' => true, 'is_active' => true, 'settings' => json_encode([]), 'created_at' => now(), 'updated_at' => now()]
        );
    }

    public function down(): void
    {
        DB::table('ai_models')->where('code', 'gpt-6-luna')->delete();
    }
};
