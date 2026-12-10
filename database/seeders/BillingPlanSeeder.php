<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BillingPlanSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $plans = [
            ['trial', 'Trial', 0, 14], ['starter', 'Starter', 99900, 0], ['growth', 'Growth', 249900, 0], ['business', 'Business', 499900, 0],
        ];
        $rows = array_map(fn (array $plan, int $index) => [
            'public_id' => '01PLAN'.str_pad((string) ($index + 1), 20, '0', STR_PAD_LEFT), 'code' => $plan[0], 'name' => $plan[1],
            'description' => null, 'billing_interval' => 'month', 'price_minor' => $plan[2], 'currency' => 'INR', 'trial_days' => $plan[3],
            'is_active' => true, 'is_featured' => $plan[0] === 'growth', 'sort_order' => $index + 1, 'created_at' => $now, 'updated_at' => $now,
        ], $plans, array_keys($plans));
        DB::table('plans')->upsert($rows, ['code'], ['name', 'description', 'billing_interval', 'price_minor', 'currency', 'trial_days', 'is_active', 'is_featured', 'sort_order', 'updated_at']);
    }
}
