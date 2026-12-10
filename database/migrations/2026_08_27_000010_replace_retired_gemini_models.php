<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $providerId = DB::table('ai_providers')->where('code', 'gemini')->value('id');
        if (! $providerId) return;

        DB::table('ai_models')->where('provider_id', $providerId)
            ->where('code', 'gemini-2.5-flash')
            ->update(['code' => 'gemini-3.5-flash', 'name' => 'Gemini 3.5 Flash', 'updated_at' => now()]);
        DB::table('ai_models')->where('provider_id', $providerId)
            ->where('code', 'gemini-2.5-flash-image')
            ->update(['code' => 'gemini-3.1-flash-image', 'name' => 'Gemini 3.1 Flash Image', 'updated_at' => now()]);
    }

    public function down(): void
    {
        $providerId = DB::table('ai_providers')->where('code', 'gemini')->value('id');
        if (! $providerId) return;
        DB::table('ai_models')->where('provider_id', $providerId)->where('code', 'gemini-3.5-flash')->update(['code' => 'gemini-2.5-flash', 'name' => 'Gemini 2.5 Flash', 'updated_at' => now()]);
        DB::table('ai_models')->where('provider_id', $providerId)->where('code', 'gemini-3.1-flash-image')->update(['code' => 'gemini-2.5-flash-image', 'name' => 'Gemini 2.5 Flash Image', 'updated_at' => now()]);
    }
};
