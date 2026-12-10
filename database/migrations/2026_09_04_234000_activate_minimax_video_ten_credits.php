<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $provider = DB::table('ai_providers')->where('code', 'minimax')->first();
            $model = DB::table('ai_models')->where('provider_id', $provider?->id)->where('code', 'MiniMax-Hailuo-2.3')->lockForUpdate()->first();
            if (! $provider || ! $model) {
                throw new RuntimeException('Register the MiniMax video model before activating its rate.');
            }
            $settings = json_decode($model->settings ?: '{}', true);
            $settings['credits'] = 10;
            $settings['durations'] = [6];
            $settings['resolutions'] = ['1080p'];
            DB::table('ai_models')->where('id', $model->id)->update(['is_active' => true, 'settings' => json_encode($settings), 'updated_at' => now()]);
            DB::table('ai_providers')->where('id', $provider->id)->update(['is_active' => true, 'updated_at' => now()]);
            DB::table('credit_rate_cards')->where('model_id', $model->id)->where('feature_code', 'ai_video_generation')->where('is_active', '1')->update(['is_active' => '0', 'effective_until' => now(), 'updated_at' => now()]);
            DB::table('credit_rate_cards')->insert(['feature_code' => 'ai_video_generation', 'provider_id' => $provider->id, 'model_id' => $model->id, 'unit_type' => 'generation', 'unit_size' => 1, 'credits_per_unit' => 10, 'minimum_credits' => 10, 'effective_from' => now(), 'is_active' => '1', 'created_at' => now(), 'updated_at' => now()]);
        });
    }

    public function down(): void
    {
        // Financial configuration history is retained; reverse through a new audited rate change.
    }
};
