<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const MODEL = 'muse-video-2-ext';

    public function up(): void
    {
        DB::transaction(function (): void {
            $provider = DB::table('ai_providers')->where('code', 'apimart')->firstOrFail();
            $model = DB::table('ai_models')->where('provider_id', $provider->id)->where('code', self::MODEL);
            $id = $model->value('id');
            $rate = $id === null ? null : $this->rates($id)->orderByDesc('is_active')->orderByDesc('id')->first();
            $credits = $rate ? ($rate->minimum_credits ?: $rate->credits_per_unit) : 10;
            $values = [
                'name' => 'Muse Video 2 Ext',
                'model_type' => 'video',
                'supports_vision' => true,
                'is_active' => true,
                'updated_at' => now(),
                'settings' => json_encode([
                    'credential_key' => 'muse', 'payload_family' => 'muse', 'credits' => $credits,
                    'modes' => ['standard', 'start_end', 'any_frame'],
                    'ratios' => ['16:9', '9:16', '1:1', '4:3', '3:4', '3:2', '2:3', '21:9', 'adaptive'],
                    'resolutions' => ['720p'], 'durations' => range(4, 30), 'duration_default' => 10,
                    'max_references' => 10, 'generate_audio' => true, 'audio_control' => 'native',
                    'camera_control' => 'prompt', 'estimated_seconds' => 300,
                    // Muse uses a 720p target tier and can return a shorter side below 720 pixels.
                    'verify_resolution' => false,
                ], JSON_THROW_ON_ERROR),
            ];

            if ($id === null) {
                $id = DB::table('ai_models')->insertGetId($values + [
                    'provider_id' => $provider->id, 'code' => self::MODEL, 'created_at' => now(),
                ]);
            } else {
                $model->update($values);
            }

            if (! $this->rates($id)->where('is_active', '1')->exists()) {
                DB::table('credit_rate_cards')->insert([
                    'provider_id' => $provider->id, 'model_id' => $id, 'feature_code' => 'ai_video_generation',
                    'unit_type' => $rate->unit_type ?? 'generation', 'unit_size' => $rate->unit_size ?? 1,
                    'credits_per_unit' => $rate->credits_per_unit ?? $credits,
                    'minimum_credits' => $rate->minimum_credits ?? $credits,
                    'is_active' => '1', 'effective_from' => now(), 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        });
    }

    public function down(): void
    {
        DB::transaction(function (): void {
            $providerId = DB::table('ai_providers')->where('code', 'apimart')->value('id');
            $model = DB::table('ai_models')->where('provider_id', $providerId)->where('code', self::MODEL);
            $id = $model->value('id');
            if ($id === null) {
                return;
            }

            $this->rates($id)->where('is_active', '1')->update([
                'is_active' => '0', 'effective_until' => now(), 'updated_at' => now(),
            ]);
            $model->update(['is_active' => false, 'updated_at' => now()]);
        });
    }

    private function rates(int $modelId)
    {
        return DB::table('credit_rate_cards')->where('model_id', $modelId)->where('feature_code', 'ai_video_generation');
    }
};
