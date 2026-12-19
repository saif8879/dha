<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * AI Images keeps only the current models: ChatGPT 2.5, ChatGPT 2.6, Nano Banana 2, Nano Banana 3 and
 * Meta Muse Image 2. ChatGPT 2, Nano Banana Pro and Seedream 5.0 Pro are switched off (not deleted, so
 * old generations keep their model name) and their price rows are closed.
 */
return new class extends Migration
{
    private const RETIRED = ['gpt-image-2', 'gemini-3-pro-image-preview', 'doubao-seedream-5-0-lite'];

    /** The list reads in this order; ChatGPT 2.5 stays first, so it stays the default. */
    private const ORDER = ['gpt-image-2-official' => 1, 'gpt-image-2.6-flare' => 2, 'gemini-3.1-flash-image-preview' => 3, 'gemini-nano-banana-3' => 4, 'muse-image-2-ext' => 5];

    public function up(): void
    {
        DB::transaction(function (): void {
            $providerId = (int) DB::table('ai_providers')->where('code', 'apimart')->value('id');
            if ($providerId === 0) {
                return;
            }
            $retired = DB::table('ai_models')->where('provider_id', $providerId)->whereIn('code', self::RETIRED)->pluck('id');
            DB::table('ai_models')->whereIn('id', $retired)->update(['is_active' => false, 'updated_at' => now()]);
            DB::table('credit_rate_cards')->whereIn('model_id', $retired)->where('feature_code', 'ai_image_generation')->where('is_active', '1')
                ->update(['is_active' => '0', 'effective_until' => now(), 'updated_at' => now()]);
            $this->order($providerId, self::ORDER);
        });
    }

    public function down(): void
    {
        DB::transaction(function (): void {
            $providerId = (int) DB::table('ai_providers')->where('code', 'apimart')->value('id');
            if ($providerId === 0) {
                return;
            }
            $retired = DB::table('ai_models')->where('provider_id', $providerId)->whereIn('code', self::RETIRED)->pluck('id');
            DB::table('ai_models')->whereIn('id', $retired)->update(['is_active' => true, 'updated_at' => now()]);
            foreach ($retired as $modelId) {
                $latest = DB::table('credit_rate_cards')->where('model_id', $modelId)->where('feature_code', 'ai_image_generation')->latest('id')->first();
                if ($latest) {
                    DB::table('credit_rate_cards')->where('id', $latest->id)->update(['is_active' => '1', 'effective_until' => null, 'updated_at' => now()]);
                }
            }
            $this->order($providerId, ['gpt-image-2-official' => 1, 'gpt-image-2.6-flare' => 2, 'gpt-image-2' => 3, 'gemini-3-pro-image-preview' => 4,
                'gemini-3.1-flash-image-preview' => 5, 'gemini-nano-banana-3' => 6, 'doubao-seedream-5-0-lite' => 7, 'muse-image-2-ext' => 8]);
        });
    }

    /** @param array<string, int> $order */
    private function order(int $providerId, array $order): void
    {
        foreach (DB::table('ai_models')->where('provider_id', $providerId)->whereIn('code', array_keys($order))->get(['id', 'code', 'settings']) as $model) {
            $settings = json_decode((string) $model->settings, true) ?: [];
            $settings['display_order'] = $order[$model->code];
            DB::table('ai_models')->where('id', $model->id)->update(['settings' => json_encode($settings, JSON_THROW_ON_ERROR), 'updated_at' => now()]);
        }
    }
};
