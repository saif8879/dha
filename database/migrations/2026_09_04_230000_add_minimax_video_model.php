<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('ai_providers')->insertOrIgnore(['code' => 'minimax', 'name' => 'MiniMax', 'provider_type' => 'cloud', 'api_base_url' => 'https://api.minimax.io', 'is_active' => true, 'settings' => '{}', 'created_at' => now(), 'updated_at' => now()]);
        $provider = DB::table('ai_providers')->where('code', 'minimax')->value('id');
        if (DB::table('ai_models')->where('provider_id', $provider)->where('code', 'MiniMax-Hailuo-2.3')->exists()) {
            return;
        }
        $settings = ['durations' => [6], 'resolutions' => ['1080p'], 'modes' => ['standard'], 'ratios' => ['16:9'], 'max_references' => 1, 'generate_audio' => false, 'estimated_seconds' => 300];
        // Commercial credits require an explicit operator value, never infer provider pricing.
        $credits = (int) config('services.minimax.video_credits');
        if ($credits > 0) {
            $settings['credits'] = $credits;
        }
        DB::table('ai_models')->insert(['provider_id' => $provider, 'code' => 'MiniMax-Hailuo-2.3', 'name' => 'MiniMax Hailuo 2.3', 'model_type' => 'video', 'supports_tools' => false, 'supports_vision' => true, 'is_active' => true, 'settings' => json_encode($settings), 'created_at' => now(), 'updated_at' => now()]);
    }

    public function down(): void
    {
        // Preserve model IDs referenced by generation and billing history.
    }
};
