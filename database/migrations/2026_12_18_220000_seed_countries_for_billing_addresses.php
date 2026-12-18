<?php

use Carbon\Language;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $countries = [];
        foreach (Language::regions() as $code => $name) {
            $countries[] = ['iso2' => $code, 'name' => $name, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now];
        }
        foreach (array_chunk($countries, 100) as $batch) {
            DB::table('countries')->insertOrIgnore($batch);
        }
    }

    public function down(): void
    {
        // Retain country data referenced by business and branch addresses.
    }
};
