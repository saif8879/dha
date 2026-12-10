<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            DB::table('ai_providers')->updateOrInsert(['code' => 'apimart'], ['name' => 'APIMart', 'provider_type' => 'cloud', 'api_base_url' => 'https://api.apimart.ai', 'is_active' => true, 'settings' => json_encode(['delivery' => 'async_task']), 'created_at' => now(), 'updated_at' => now()]);
            $providerId = DB::table('ai_providers')->where('code', 'apimart')->value('id');
            DB::table('ai_models')->updateOrInsert(['provider_id' => $providerId, 'code' => 'seedance-2.5'], ['name' => 'Seedance 2.5', 'model_type' => 'video', 'context_window' => 0, 'supports_vision' => true, 'is_active' => true, 'settings' => json_encode(['credits' => 10, 'modes' => ['standard', 'start_end', 'any_frame'], 'ratios' => ['16:9', '9:16'], 'resolutions' => ['720p', '1080p'], 'durations' => [5, 10], 'generate_audio' => true, 'max_references' => 8, 'estimated_seconds' => 240]), 'created_at' => now(), 'updated_at' => now()]);
            $modelId = DB::table('ai_models')->where('provider_id', $providerId)->where('code', 'seedance-2.5')->value('id');
            DB::table('credit_rate_cards')->updateOrInsert(['feature_code' => 'ai_video_generation', 'model_id' => $modelId, 'is_active' => '1'], ['provider_id' => $providerId, 'unit_type' => 'generation', 'unit_size' => 1, 'credits_per_unit' => 10, 'minimum_credits' => 10, 'effective_from' => now(), 'effective_until' => null, 'created_at' => now(), 'updated_at' => now()]);
        });
    }

    public function down(): void
    {
        $providerId = DB::table('ai_providers')->where('code', 'apimart')->value('id');
        if ($providerId) {
            DB::table('credit_rate_cards')->where('provider_id', $providerId)->update(['is_active' => '0', 'effective_until' => now(), 'updated_at' => now()]);
            DB::table('ai_models')->where('provider_id', $providerId)->update(['is_active' => false, 'updated_at' => now()]);
            DB::table('ai_providers')->where('id', $providerId)->update(['is_active' => false, 'updated_at' => now()]);
        }
    }
};
