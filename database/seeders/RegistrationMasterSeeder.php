<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RegistrationMasterSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedBusinessCategories([
            'Retail',
            'Real Estate',
            'Healthcare',
            'Education',
            'Automobile',
            'Financial Services',
            'Hospitality',
            'Travel',
            'Consulting',
            'Manufacturing',
        ], [
            'software_it' => 'Software & IT Services',
            'marketing_advertising' => 'Marketing & Advertising',
            'food_restaurant' => 'Food & Restaurant',
            'beauty_wellness' => 'Beauty & Wellness',
            'construction_interiors' => 'Construction & Interiors',
            'logistics' => 'Logistics & Transport',
            'other' => 'Other',
        ]);
        $this->seedSimple('customer_sources', ['Email', 'WhatsApp', 'Facebook', 'Instagram', 'Excel', 'Website', 'Online', 'Offline', 'Referral', 'IndiaMART', 'Justdial', 'Other']);
        $this->seedSimple('company_roles', ['Founder', 'Owner', 'Director', 'CEO', 'Manager', 'Sales Manager', 'Marketing Manager', 'Sales Executive', 'Support Executive', 'Freelancer', 'Other']);
        $this->seedSimple('acquisition_sources', ['Google Search', 'Social Media', 'Referral', 'YouTube', 'Event', 'Sales Team', 'Other']);

        $now = now();
        $tools = ['Lead Management', 'WhatsApp Automation', 'AI Customer Agent', 'AI Content', 'Meta Ads', 'Customer Re-engagement'];
        $rows = array_map(fn (string $name, int $index) => [
            'code' => Str::slug($name, '_'), 'name' => $name, 'description' => null,
            'is_active' => true, 'sort_order' => $index + 1, 'created_at' => $now, 'updated_at' => $now,
        ], $tools, array_keys($tools));
        DB::table('dhanode_tools')->upsert($rows, ['code'], ['name', 'description', 'is_active', 'sort_order', 'updated_at']);
    }

    private function seedBusinessCategories(array $names, array $withCode = []): void
    {
        $names = array_merge(array_combine(array_map(fn (string $name) => Str::slug($name, '_'), $names), $names), $withCode);
        $now = now();
        $rows = array_map(fn (string $code, string $name, int $index) => [
            'public_id' => (string) Str::ulid(), 'code' => $code, 'name' => $name,
            'description' => null, 'icon' => null, 'default_training_schema' => null,
            'is_active' => true, 'sort_order' => $index + 1, 'created_at' => $now, 'updated_at' => $now,
        ], array_keys($names), $names, range(0, count($names) - 1));
        DB::table('business_categories')->upsert($rows, ['code'], ['name', 'description', 'icon', 'default_training_schema', 'is_active', 'sort_order', 'updated_at']);
    }

    private function seedSimple(string $table, array $names): void
    {
        $now = now();
        $rows = array_map(fn (string $name, int $index) => [
            'code' => Str::slug($name, '_'), 'name' => $name, 'is_active' => true,
            'sort_order' => $index + 1, 'created_at' => $now, 'updated_at' => $now,
        ], $names, array_keys($names));
        DB::table($table)->upsert($rows, ['code'], ['name', 'is_active', 'sort_order', 'updated_at']);
    }
}
