<?php

namespace Database\Seeders;

use App\Services\Billing\PlanCatalogService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class BillingPlanSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $plans = [
            ['trial', 'Trial', 0, 14], ['starter', 'Starter', 99900, 0], ['growth', 'Professional', 249900, 0], ['business', 'Business', 499900, 0],
        ];
        $rows = array_map(fn (array $plan, int $index) => [
            'public_id' => '01PLAN'.str_pad((string) ($index + 1), 20, '0', STR_PAD_LEFT), 'code' => $plan[0], 'name' => $plan[1],
            'description' => [
                'trial' => 'Try Dhanode before you choose a plan.',
                'starter' => 'For one small business ready for its first AI-powered WhatsApp.',
                'growth' => 'For teams where slow follow-up is already costing them real money.',
                'business' => 'For growing companies that run many branches or businesses on one panel.',
            ][$plan[0]], 'billing_interval' => 'month', 'price_minor' => $plan[2], 'currency' => 'INR', 'trial_days' => $plan[3],
            'is_active' => true, 'is_featured' => $plan[0] === 'growth', 'sort_order' => $index + 1, 'created_at' => $now, 'updated_at' => $now,
        ], $plans, array_keys($plans));
        DB::table('plans')->upsert($rows, ['code'], ['name', 'description', 'billing_interval', 'price_minor', 'currency', 'trial_days', 'is_active', 'is_featured', 'sort_order', 'updated_at']);
        app(PlanCatalogService::class)->seedMissingFeatures();
    }
}
