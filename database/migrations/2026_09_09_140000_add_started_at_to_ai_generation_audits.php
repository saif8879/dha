<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ai_generation_audits', function (Blueprint $table): void {
            $table->timestamp('started_at')->nullable()->after('requested_at');
        });

        // Historical provider-start timestamps were not recorded. Using the
        // request time is the only truthful lower-bound available for old rows.
        DB::table('ai_generation_audits')
            ->whereNotNull('responded_at')
            ->whereNull('started_at')
            ->update(['started_at' => DB::raw('requested_at')]);
    }

    public function down(): void
    {
        Schema::table('ai_generation_audits', function (Blueprint $table): void {
            $table->dropColumn('started_at');
        });
    }
};
