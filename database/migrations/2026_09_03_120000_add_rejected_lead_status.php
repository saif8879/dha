<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('lead_statuses')->whereNull('business_id')->where('code', 'rejected')->exists()) {
            DB::table('lead_statuses')->insert([
                'business_id' => null,
                'code' => 'rejected',
                'name' => 'Rejected',
                'category' => 'lost',
                'color' => '#DC2626',
                'sort_order' => 7,
                'is_system' => true,
                'is_final' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        DB::table('lead_statuses')->whereNull('business_id')->where('code', 'rejected')->delete();
    }
};