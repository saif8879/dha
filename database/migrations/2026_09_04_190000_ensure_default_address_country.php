<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('countries')->insertOrIgnore([
            'iso2' => 'IN', 'iso3' => 'IND', 'name' => 'India',
            'phone_code' => '+91', 'currency_code' => 'INR',
            'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        // Retain master data: business and branch addresses may reference it.
    }
};
