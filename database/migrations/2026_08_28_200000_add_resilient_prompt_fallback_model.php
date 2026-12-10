<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $providerId = DB::table('ai_providers')->where('code', 'gemini')->value('id');
        if (! $providerId) return;
        DB::table('ai_models')->updateOrInsert(
            ['provider_id' => $providerId, 'code' => 'gemini-3.1-flash-lite'],
            ['name' => 'Gemini 3.1 Flash Lite', 'model_type' => 'chat', 'is_active' => true, 'updated_at' => now(), 'created_at' => now()]
        );
    }

    public function down(): void
    {
        DB::table('ai_models')->where('code', 'gemini-3.1-flash-lite')->delete();
    }
};