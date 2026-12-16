<?php

namespace Database\Seeders;

use App\Services\Billing\PlanCatalogService;
use Illuminate\Database\Seeder;

/** The free trial and the Monthly Bundle packages (Launch, Grow, Scale, Empire), from config/monthly-bundle.json. */
class BillingPlanSeeder extends Seeder
{
    public function run(): void
    {
        app(PlanCatalogService::class)->syncFromBundle(true);
    }
}
