<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class LanguageSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $languages = [
            ['en', 'English', 'English'], ['hi', 'Hindi', 'हिन्दी'], ['mr', 'Marathi', 'मराठी'],
            ['gu', 'Gujarati', 'ગુજરાતી'], ['bn', 'Bengali', 'বাংলা'], ['ta', 'Tamil', 'தமிழ்'],
            ['te', 'Telugu', 'తెలుగు'], ['kn', 'Kannada', 'ಕನ್ನಡ'], ['ml', 'Malayalam', 'മലയാളം'],
            ['pa', 'Punjabi', 'ਪੰਜਾਬੀ'], ['ur', 'Urdu', 'اردو'],
        ];
        $rows = array_map(fn (array $item, int $index) => [
            'code' => $item[0], 'name' => $item[1], 'native_name' => $item[2],
            'is_active' => true, 'sort_order' => $index + 1, 'created_at' => $now, 'updated_at' => $now,
        ], $languages, array_keys($languages));
        DB::table('languages')->upsert($rows, ['code'], ['name', 'native_name', 'is_active', 'sort_order', 'updated_at']);
    }
}
