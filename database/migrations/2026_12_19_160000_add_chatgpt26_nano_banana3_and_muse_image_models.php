<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Adds three APIMart image models to AI Images: ChatGPT 2.6, Nano Banana 3 and Meta Muse Image 2.
 * Model ids are the ones APIMart documents (apimart.ai/model/...). Each model has its own key slot
 * (config services.apimart.image_keys) and falls back to APIMART_API_KEY, like the existing image models.
 * Price: the standard AI image price (8 credits), the same as every other image model.
 */
return new class extends Migration
{
    private const MODELS = [
        'gpt-image-2.6-flare' => ['ChatGPT 2.6', [
            'credential_key' => 'chatgpt26', 'display_order' => 2, 'resolution' => '2k', 'quality' => 'high', 'estimated_seconds' => 130,
        ]],
        'gemini-nano-banana-3' => ['Nano Banana 3', [
            'credential_key' => 'nano_banana_3', 'display_order' => 6, 'resolution' => '2K', 'estimated_seconds' => 90,
        ]],
        'muse-image-2-ext' => ['Meta Muse Image 2', [
            'credential_key' => 'muse_image_2', 'display_order' => 8, 'resolution' => '2K', 'payload_family' => 'muse', 'estimated_seconds' => 90,
        ]],
    ];

    /**
     * The list reads: ChatGPT 2.5, 2.6, 2, Nano Banana Pro, 2, 3, Seedream, Muse.
     * ChatGPT 2.5 stays first, so it stays the default model. Each entry is [old position, new position].
     */
    private const ORDER = [
        'gpt-image-2-official' => [1, 1], 'gpt-image-2' => [2, 3], 'gemini-3-pro-image-preview' => [3, 4],
        'gemini-3.1-flash-image-preview' => [4, 5], 'doubao-seedream-5-0-lite' => [5, 7],
    ];

    private const CREDITS = 8;

    public function up(): void
    {
        DB::transaction(function (): void {
            $providerId = (int) DB::table('ai_providers')->where('code', 'apimart')->value('id');
            if ($providerId === 0) {
                return;
            }

            $this->reorder($providerId, 1);

            foreach (self::MODELS as $code => [$name, $settings]) {
                $settings = ['api_model' => $code, 'credits' => self::CREDITS] + $settings;
                $existing = DB::table('ai_models')->where('provider_id', $providerId)->where('code', $code)->first();
                $values = [
                    'name' => $name, 'model_type' => 'image', 'context_window' => 0, 'input_cost_units' => 0, 'output_cost_units' => 0,
                    'supports_tools' => false, 'supports_vision' => true, 'is_active' => true,
                    'settings' => json_encode($settings, JSON_THROW_ON_ERROR), 'updated_at' => now(),
                ];
                if ($existing) {
                    DB::table('ai_models')->where('id', $existing->id)->update($values);
                    $modelId = (int) $existing->id;
                } else {
                    $modelId = (int) DB::table('ai_models')->insertGetId($values + ['provider_id' => $providerId, 'code' => $code, 'created_at' => now()]);
                }

                if (! $this->rates($modelId)->where('is_active', '1')->exists()) {
                    DB::table('credit_rate_cards')->insert([
                        'provider_id' => $providerId, 'model_id' => $modelId, 'feature_code' => 'ai_image_generation',
                        'unit_type' => 'generation', 'unit_size' => 1,
                        'credits_per_unit' => self::CREDITS, 'minimum_credits' => self::CREDITS,
                        'effective_from' => now(), 'effective_until' => null, 'is_active' => '1',
                        'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        });
    }

    public function down(): void
    {
        DB::transaction(function (): void {
            $providerId = (int) DB::table('ai_providers')->where('code', 'apimart')->value('id');
            if ($providerId === 0) {
                return;
            }

            // Keep the rows: generated images point at them. Switch them off instead.
            $ids = DB::table('ai_models')->where('provider_id', $providerId)->whereIn('code', array_keys(self::MODELS))->pluck('id');
            DB::table('credit_rate_cards')->where('feature_code', 'ai_image_generation')->whereIn('model_id', $ids)->where('is_active', '1')
                ->update(['is_active' => '0', 'effective_until' => now(), 'updated_at' => now()]);
            DB::table('ai_models')->whereIn('id', $ids)->update(['is_active' => false, 'updated_at' => now()]);
            $this->reorder($providerId, 0);
        });
    }

    private function reorder(int $providerId, int $column): void
    {
        foreach (self::ORDER as $code => $positions) {
            $model = DB::table('ai_models')->where('provider_id', $providerId)->where('code', $code)->first(['id', 'settings']);
            if (! $model) {
                continue;
            }
            $settings = json_decode((string) $model->settings, true) ?: [];
            $settings['display_order'] = $positions[$column];
            DB::table('ai_models')->where('id', $model->id)->update(['settings' => json_encode($settings, JSON_THROW_ON_ERROR), 'updated_at' => now()]);
        }
    }

    private function rates(int $modelId)
    {
        return DB::table('credit_rate_cards')->where('model_id', $modelId)->where('feature_code', 'ai_image_generation');
    }
};
