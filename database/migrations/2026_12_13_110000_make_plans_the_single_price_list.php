<?php

use App\Services\Billing\PlanCatalogService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // The public name of the middle plan is "Professional". The code stays "growth", so subscriptions are not affected.
        DB::table('plans')->where('code', 'growth')->where('name', 'Growth')->update(['name' => 'Professional', 'updated_at' => now()]);
        foreach ([
            'trial' => 'Try Dhanode before you choose a plan.',
            'starter' => 'For one small business ready for its first AI-powered WhatsApp.',
            'growth' => 'For teams where slow follow-up is already costing them real money.',
            'business' => 'For growing companies that run many branches or businesses on one panel.',
        ] as $code => $description) {
            DB::table('plans')->where('code', $code)->whereNull('description')->update(['description' => $description, 'updated_at' => now()]);
        }
        app(PlanCatalogService::class)->seedMissingFeatures();
    }

    public function down(): void
    {
        DB::table('plans')->where('code', 'growth')->where('name', 'Professional')->update(['name' => 'Growth']);
    }
};
