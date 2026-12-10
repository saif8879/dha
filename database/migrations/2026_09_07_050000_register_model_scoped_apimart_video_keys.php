<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::transaction(function (): void {
            DB::table('ai_providers')->updateOrInsert(
                ['code' => 'apimart'],
                [
                    'name' => 'APIMart',
                    'provider_type' => 'cloud',
                    'api_base_url' => 'https://api.apimart.ai',
                    'is_active' => true,
                    'settings' => json_encode(['delivery' => 'async_task', 'authentication' => 'model_scoped']),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
            $providerId = DB::table('ai_providers')->where('code', 'apimart')->value('id');

            $models = [
                [
                    'code' => 'veo3.1-fast',
                    'name' => 'VEO 3.1 Fast',
                    'settings' => [
                        'api_model' => 'veo3.1-fast', 'credential_key' => 'omni', 'payload_family' => 'veo', 'credits' => 10,
                        'modes' => ['standard', 'start_end', 'any_frame'], 'ratios' => ['16:9', '9:16'],
                        'resolutions' => ['720p', '1080p', '4k'], 'durations' => [8],
                        'generate_audio' => false, 'max_references' => 3, 'estimated_seconds' => 240,
                    ],
                ],
                [
                    'code' => 'seedance-2.5',
                    'name' => 'Seedance 2.5',
                    'settings' => [
                        'api_model' => 'seedance-2.5', 'credential_key' => 'seedance25', 'payload_family' => 'seedance', 'credits' => 10,
                        'modes' => ['standard', 'start_end', 'any_frame'], 'ratios' => ['16:9', '9:16'],
                        'resolutions' => ['720p', '1080p'], 'durations' => [5, 10],
                        'generate_audio' => true, 'max_references' => 8, 'estimated_seconds' => 240,
                    ],
                ],
                [
                    'code' => 'seedance-2.0',
                    'name' => 'Seedance 2.0',
                    'settings' => [
                        'api_model' => 'seedance-2.0', 'credential_key' => 'seedance20', 'payload_family' => 'seedance', 'credits' => 10,
                        'modes' => ['standard', 'start_end', 'any_frame'],
                        'ratios' => ['16:9', '9:16', '1:1', '4:3', '3:4', '21:9'],
                        'resolutions' => ['480p', '720p', '1080p'], 'durations' => range(4, 15),
                        'generate_audio' => true, 'max_references' => 9, 'estimated_seconds' => 240,
                    ],
                ],
                [
                    'code' => 'kling-v3-omni',
                    'name' => 'Kling v3 Omni',
                    'settings' => [
                        'api_model' => 'kling-v3-omni', 'credential_key' => 'kling', 'payload_family' => 'kling', 'credits' => 10,
                        'modes' => ['standard', 'start_end', 'any_frame'], 'ratios' => ['16:9', '9:16', '1:1'],
                        'resolutions' => ['720p', '1080p', '4k'], 'durations' => range(3, 15),
                        'generate_audio' => true, 'max_references' => 3, 'estimated_seconds' => 300,
                    ],
                ],
                [
                    'code' => 'grok-imagine-1.5-video-apimart',
                    'name' => 'Grok Imagine 1.5 Video',
                    'settings' => [
                        'api_model' => 'grok-imagine-1.5-video-apimart', 'credential_key' => 'grok', 'payload_family' => 'grok', 'credits' => 10,
                        'modes' => ['standard', 'any_frame'], 'ratios' => ['16:9', '9:16', '1:1', '3:2', '2:3'],
                        'resolutions' => ['480p', '720p'], 'durations' => range(6, 15),
                        'generate_audio' => false, 'max_references' => 7, 'estimated_seconds' => 240,
                    ],
                ],
                [
                    'code' => 'MiniMax-Hailuo-2.3',
                    'name' => 'MiniMax Hailuo 2.3',
                    'settings' => [
                        'api_model' => 'MiniMax-Hailuo-2.3', 'credential_key' => 'minimax', 'payload_family' => 'minimax', 'credits' => 10,
                        'modes' => ['standard'], 'ratios' => ['16:9', '9:16'],
                        'resolutions' => ['768p', '1080p'], 'durations' => [6, 10],
                        'duration_by_resolution' => ['768p' => [6, 10], '1080p' => [6]],
                        'generate_audio' => false, 'max_references' => 1, 'estimated_seconds' => 300,
                    ],
                ],
            ];

            foreach ($models as $definition) {
                DB::table('ai_models')->updateOrInsert(
                    ['provider_id' => $providerId, 'code' => $definition['code']],
                    [
                        'name' => $definition['name'], 'model_type' => 'video', 'context_window' => 0,
                        'input_cost_units' => 0, 'output_cost_units' => 0, 'supports_tools' => false,
                        'supports_vision' => true, 'is_active' => true, 'settings' => json_encode($definition['settings']),
                        'created_at' => now(), 'updated_at' => now(),
                    ]
                );
                $modelId = DB::table('ai_models')->where('provider_id', $providerId)->where('code', $definition['code'])->value('id');
                DB::table('credit_rate_cards')->updateOrInsert(
                    ['feature_code' => 'ai_video_generation', 'model_id' => $modelId, 'is_active' => '1'],
                    [
                        'provider_id' => $providerId, 'unit_type' => 'generation', 'unit_size' => 1,
                        'credits_per_unit' => $definition['settings']['credits'], 'minimum_credits' => $definition['settings']['credits'],
                        'effective_from' => now(), 'effective_until' => null, 'created_at' => now(), 'updated_at' => now(),
                    ]
                );
            }
        });
    }

    public function down(): void
    {
        $providerId = DB::table('ai_providers')->where('code', 'apimart')->value('id');
        if (! $providerId) {
            return;
        }

        $codes = ['veo3.1-fast', 'seedance-2.5', 'seedance-2.0', 'kling-v3-omni', 'grok-imagine-1.5-video-apimart', 'MiniMax-Hailuo-2.3'];
        $modelIds = DB::table('ai_models')->where('provider_id', $providerId)->whereIn('code', $codes)->pluck('id');
        DB::table('credit_rate_cards')->whereIn('model_id', $modelIds)->where('feature_code', 'ai_video_generation')
            ->update(['is_active' => '0', 'effective_until' => now(), 'updated_at' => now()]);
        DB::table('ai_models')->whereIn('id', $modelIds)->update(['is_active' => false, 'updated_at' => now()]);
    }
};
