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
            $providerId = (int) DB::table('ai_providers')->where('code', 'apimart')->value('id');

            DB::table('ai_models')->where('model_type', 'image')->update(['is_active' => false, 'updated_at' => now()]);
            DB::table('credit_rate_cards')->where('feature_code', 'ai_image_generation')
                ->update(['is_active' => '0', 'effective_until' => now(), 'updated_at' => now()]);

            $imageModels = [
                [
                    'code' => 'gpt-image-2-official',
                    'name' => 'ChatGPT 2.5',
                    'settings' => ['api_model' => 'gpt-image-2-official', 'credential_key' => 'chatgpt25', 'display_order' => 1, 'resolution' => '2k', 'quality' => 'high', 'credits' => 10, 'estimated_seconds' => 130],
                ],
                [
                    'code' => 'gpt-image-2',
                    'name' => 'ChatGPT 2',
                    'settings' => ['api_model' => 'gpt-image-2', 'credential_key' => 'chatgpt2', 'display_order' => 2, 'resolution' => '2k', 'credits' => 10, 'estimated_seconds' => 90],
                ],
                [
                    'code' => 'gemini-3-pro-image-preview',
                    'name' => 'Nano Banana Pro',
                    'settings' => ['api_model' => 'gemini-3-pro-image-preview', 'credential_key' => 'nano_banana_pro', 'display_order' => 3, 'resolution' => '2K', 'credits' => 10, 'estimated_seconds' => 90],
                ],
                [
                    'code' => 'gemini-3.1-flash-image-preview',
                    'name' => 'Nano Banana 2',
                    'settings' => ['api_model' => 'gemini-3.1-flash-image-preview', 'credential_key' => 'nano_banana_2', 'display_order' => 4, 'resolution' => '2K', 'credits' => 10, 'estimated_seconds' => 75],
                ],
                [
                    'code' => 'doubao-seedream-5-0-lite',
                    'name' => 'Seedream 5.0 Pro',
                    'settings' => ['api_model' => 'doubao-seedream-5-0-lite', 'credential_key' => 'seedream50pro', 'display_order' => 5, 'resolution' => '2K', 'credits' => 10, 'estimated_seconds' => 120],
                ],
            ];

            foreach ($imageModels as $definition) {
                DB::table('ai_models')->updateOrInsert(
                    ['provider_id' => $providerId, 'code' => $definition['code']],
                    [
                        'name' => $definition['name'],
                        'model_type' => 'image',
                        'context_window' => 0,
                        'input_cost_units' => 0,
                        'output_cost_units' => 0,
                        'supports_tools' => false,
                        'supports_vision' => true,
                        'is_active' => true,
                        'settings' => json_encode($definition['settings']),
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
                $modelId = (int) DB::table('ai_models')->where('provider_id', $providerId)->where('code', $definition['code'])->value('id');
                DB::table('credit_rate_cards')->updateOrInsert(
                    ['feature_code' => 'ai_image_generation', 'model_id' => $modelId],
                    [
                        'provider_id' => $providerId,
                        'unit_type' => 'generation',
                        'unit_size' => 1,
                        'credits_per_unit' => $definition['settings']['credits'],
                        'minimum_credits' => $definition['settings']['credits'],
                        'effective_from' => now(),
                        'effective_until' => null,
                        'is_active' => '1',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                );
            }

            $visibleVideoCodes = ['veo3.1-fast', 'seedance-2.5'];
            $videoModels = DB::table('ai_models')->where('provider_id', $providerId)->where('model_type', 'video')->get(['id', 'code']);
            foreach ($videoModels as $videoModel) {
                $visible = in_array($videoModel->code, $visibleVideoCodes, true);
                DB::table('ai_models')->where('id', $videoModel->id)->update(['is_active' => $visible, 'updated_at' => now()]);
                DB::table('credit_rate_cards')->where('feature_code', 'ai_video_generation')->where('model_id', $videoModel->id)
                    ->update(['is_active' => $visible ? '1' : '0', 'effective_until' => $visible ? null : now(), 'updated_at' => now()]);
            }
        });
    }

    public function down(): void
    {
        DB::transaction(function (): void {
            $providerId = DB::table('ai_providers')->where('code', 'apimart')->value('id');
            if (! $providerId) {
                return;
            }

            $imageCodes = ['gpt-image-2-official', 'gpt-image-2', 'gemini-3-pro-image-preview', 'gemini-3.1-flash-image-preview', 'doubao-seedream-5-0-lite'];
            $imageIds = DB::table('ai_models')->where('provider_id', $providerId)->whereIn('code', $imageCodes)->pluck('id');
            DB::table('credit_rate_cards')->where('feature_code', 'ai_image_generation')->whereIn('model_id', $imageIds)
                ->update(['is_active' => '0', 'effective_until' => now(), 'updated_at' => now()]);
            DB::table('ai_models')->whereIn('id', $imageIds)->update(['is_active' => false, 'updated_at' => now()]);

            DB::table('ai_models')->where('model_type', 'image')->where('provider_id', '!=', $providerId)
                ->update(['is_active' => true, 'updated_at' => now()]);
            $legacyImageIds = DB::table('ai_models')->where('model_type', 'image')->where('provider_id', '!=', $providerId)->pluck('id');
            DB::table('credit_rate_cards')->where('feature_code', 'ai_image_generation')->whereIn('model_id', $legacyImageIds)
                ->update(['is_active' => '1', 'effective_until' => null, 'updated_at' => now()]);

            $videoCodes = ['veo3.1-fast', 'seedance-2.5', 'seedance-2.0', 'kling-v3-omni', 'grok-imagine-1.5-video-apimart', 'MiniMax-Hailuo-2.3'];
            $videoIds = DB::table('ai_models')->where('provider_id', $providerId)->whereIn('code', $videoCodes)->pluck('id');
            DB::table('ai_models')->whereIn('id', $videoIds)->update(['is_active' => true, 'updated_at' => now()]);
            DB::table('credit_rate_cards')->where('feature_code', 'ai_video_generation')->whereIn('model_id', $videoIds)
                ->update(['is_active' => '1', 'effective_until' => null, 'updated_at' => now()]);
        });
    }
};
