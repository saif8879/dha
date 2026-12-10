<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $names = [
            'gpt-image-1' => 'ChatGPT 2',
            'gemini-3-pro-image' => 'Nano Banana Pro',
            'gemini-3.1-flash-image' => 'Nano Banana Ultra',
            'gemini-2.5-flash-image' => 'Nano Banana Ultra',
            'grok-imagine-image-2.0' => 'Grok Imagine',
        ];
        $fallback = DB::table('credit_rate_cards')
            ->where('feature_code', 'ai_image_generation')
            ->whereNull('model_id')->where('is_active', '1')->first();
        foreach (DB::table('ai_models')->where('model_type', 'image')->get() as $model) {
            if (isset($names[$model->code])) {
                DB::table('ai_models')->where('id', $model->id)
                    ->update(['name' => $names[$model->code], 'updated_at' => now()]);
            }
            DB::table('credit_rate_cards')->updateOrInsert(
                ['feature_code' => 'ai_image_generation', 'provider_id' => null, 'model_id' => $model->id],
                [
                    'unit_type' => $fallback->unit_type ?? 'generation',
                    'unit_size' => $fallback->unit_size ?? 1,
                    'credits_per_unit' => $fallback->credits_per_unit ?? 10,
                    'minimum_credits' => $fallback->minimum_credits ?? 10,
                    'effective_from' => $fallback->effective_from ?? now(),
                    'effective_until' => null,
                    'is_active' => '1',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }
    }

    public function down(): void
    {
        $names = [
            'gpt-image-1' => 'OpenAI GPT Image 1',
            'gemini-3-pro-image' => 'Gemini 3 Pro Image',
            'gemini-3.1-flash-image' => 'Gemini 3.1 Flash Image',
            'gemini-2.5-flash-image' => 'Gemini 2.5 Flash Image',
            'grok-imagine-image-2.0' => 'Grok Imagine',
        ];
        foreach ($names as $code => $name) {
            DB::table('ai_models')->where('code', $code)
                ->update(['name' => $name, 'updated_at' => now()]);
        }
    }
};