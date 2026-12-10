<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    public function up(): void
    {
        $provider = DB::table('ai_providers')->where('code', 'gemini')->value('id');
        if (! $provider) return;
        foreach ([['veo-3.1-fast-generate-preview', 'Veo Fast', 80], ['veo-3.1-generate-preview', 'Veo Pro', 160]] as [$code, $name, $credits]) {
            DB::table('ai_models')->updateOrInsert(['provider_id' => $provider, 'code' => $code], ['name' => $name, 'model_type' => 'video', 'context_window' => 0, 'supports_vision' => true, 'is_active' => true, 'settings' => json_encode(['credits' => $credits]), 'updated_at' => now(), 'created_at' => now()]);
        }
    }
    public function down(): void { DB::table('ai_models')->whereIn('code', ['veo-3.1-fast-generate-preview', 'veo-3.1-generate-preview'])->delete(); }
};