<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $provider = DB::table('ai_providers')->where('code', 'openai')->value('id');
        if (! $provider || DB::table('ai_models')->where('provider_id', $provider)->where('code', 'gpt-image-2')->exists()) return;
        // Preserve model IDs and existing rate-card/schedule references.
        $model = DB::table('ai_models')->where('provider_id', $provider)->where('code', 'gpt-image-1')->first();
        if ($model) DB::table('ai_models')->where('id', $model->id)->update([
            'code' => 'gpt-image-2', 'name' => 'ChatGPT · GPT Image 2', 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Do not rewrite model configuration that an administrator may have edited.
    }
};
