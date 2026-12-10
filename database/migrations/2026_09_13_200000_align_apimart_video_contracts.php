<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function () {
            $provider = DB::table('ai_providers')->where('code', 'apimart')->value('id');
            if (! $provider) {
                return;
            }
            $old = DB::table('ai_models')->where('provider_id', $provider)->where('code', 'veo3.1-fast')->first();
            if ($old) {
                // A new row preserves historical/pending VEO tasks and their original provider ID.
                $code = 'gemini-omni-1.1-flash-ext';
                $settings = array_merge(json_decode($old->settings, true) ?: [], [
                    'api_model' => $code, 'credential_key' => 'omni', 'payload_family' => 'omni_ext',
                    'duration_default' => 6, 'durations' => [4, 6, 8, 10], 'duration_min' => 4, 'duration_max' => 10,
                    'duration_by_resolution' => [], 'auto_duration' => false,
                    'resolutions' => ['360p', '720p', '1080p', '4k'],
                    'ratios' => ['16:9', '9:16'], 'modes' => ['standard', 'any_frame'],
                    'max_references' => 3, 'reference_counts' => [0, 1, 3],
                    'generate_audio' => false, 'audio_control' => 'output_mute', 'camera_control' => 'prompt',
                    'contract_revision' => '2026-09-13',
                ]);
                $row = (array) $old;
                unset($row['id']);
                $row = array_merge($row, ['code' => $code, 'name' => 'Omni Flash 1.1 Ext', 'settings' => json_encode($settings), 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
                DB::table('ai_models')->updateOrInsert(['provider_id' => $provider, 'code' => $code], $row);
                $id = DB::table('ai_models')->where('provider_id', $provider)->where('code', $code)->value('id');
                // Preserve business pricing. Provider-specific pricing is not invented here.
                foreach (DB::table('credit_rate_cards')->where('model_id', $old->id)->where('feature_code', 'ai_video_generation')->where('is_active', '1')->limit(1)->get() as $rate) {
                    $copy = (array) $rate;
                    unset($copy['id']);
                    $copy = array_merge($copy, ['model_id' => $id, 'is_active' => '1', 'effective_until' => null, 'created_at' => now(), 'updated_at' => now()]);
                    DB::table('credit_rate_cards')->updateOrInsert(['model_id' => $id, 'feature_code' => 'ai_video_generation'], $copy);
                }
                DB::table('ai_models')->where('id', $old->id)->update(['is_active' => false, 'updated_at' => now()]);
                DB::table('credit_rate_cards')->where('model_id', $old->id)->where('feature_code', 'ai_video_generation')->update(['is_active' => '0', 'effective_until' => now(), 'updated_at' => now()]);
            }
            $seedance = DB::table('ai_models')->where('provider_id', $provider)->where('code', 'seedance-2.5')->first();
            if ($seedance) {
                $settings = array_merge(json_decode($seedance->settings, true) ?: [], [
                    'api_model' => 'seedance-2.5', 'credential_key' => 'seedance25', 'payload_family' => 'seedance',
                    'duration_default' => 5, 'durations' => range(4, 30), 'duration_min' => 4, 'duration_max' => 30,
                    'duration_by_resolution' => [], 'auto_duration' => true,
                    'resolutions' => ['480p', '720p', '1080p'],
                    'ratios' => ['16:9', '4:3', '1:1', '3:4', '9:16', '21:9', 'adaptive'],
                    'modes' => ['standard', 'start_end', 'any_frame'], 'max_references' => 30,
                    'generate_audio' => true, 'audio_control' => 'native', 'camera_control' => 'prompt',
                    'contract_revision' => '2026-09-13',
                ]);
                unset($settings['reference_counts']);
                DB::table('ai_models')->where('id', $seedance->id)->update(['settings' => json_encode($settings), 'updated_at' => now()]);
            }
        });
    }

    public function down(): void
    {
        // Do not remove model rows referenced by generated videos or restore obsolete capabilities.
    }
};
