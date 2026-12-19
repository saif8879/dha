<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * "Marketing overview" in the mobile app's More menu, for a role that can open at least one marketing channel
 * (the same rule as the website's /admin/marketing page). Apps older than 1.1.65 do not have the screen, so the
 * navigation API leaves the item out for them.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('mobile_navigation_items')) {
            return;
        }
        DB::table('mobile_navigation_items')->updateOrInsert(['code' => 'more_marketing_overview'], [
            'surface' => 'more', 'section' => 'Marketing', 'title' => 'Marketing overview', 'employee_title' => 'Marketing overview',
            'subtitle' => 'All channels, what is coming up and what needs attention', 'route' => '/marketing/overview', 'icon' => 'insights',
            'permission_codes' => json_encode(['social.view', 'linkedin.view', 'videos.create', 'meta.view']), 'match_all_permissions' => false,
            'sort_order' => 36, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        if (Schema::hasTable('mobile_navigation_items')) {
            DB::table('mobile_navigation_items')->where('code', 'more_marketing_overview')->delete();
        }
    }
};
