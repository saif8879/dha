<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $providerId = DB::table('ai_providers')->where('code', 'gemini')->value('id');
        if (! $providerId) return;
        DB::table('ai_models')->updateOrInsert(
            ['provider_id' => $providerId, 'code' => 'gemini-3-pro-image'],
            ['name' => 'Gemini 3 Pro Image', 'model_type' => 'image', 'context_window' => 0,
                'input_cost_units' => 0, 'output_cost_units' => 0, 'supports_tools' => 0,
                'supports_vision' => 1, 'is_active' => 1, 'settings' => json_encode([]),
                'updated_at' => now(), 'created_at' => now()]
        );
    }

    public function down(): void
    {
        DB::table('ai_models')->where('code', 'gemini-3-pro-image')->delete();
    }
};