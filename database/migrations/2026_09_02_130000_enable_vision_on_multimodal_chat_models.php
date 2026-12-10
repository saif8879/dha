<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('ai_models')
            ->where('model_type', 'chat')
            ->whereIn('code', ['gpt-4.1-mini', 'gemini-3.5-flash', 'gemini-3.1-flash-lite'])
            ->update(['supports_vision' => true, 'updated_at' => now()]);
    }

    public function down(): void
    {
        DB::table('ai_models')
            ->whereIn('code', ['gpt-4.1-mini', 'gemini-3.5-flash', 'gemini-3.1-flash-lite'])
            ->update(['supports_vision' => false, 'updated_at' => now()]);
    }
};
