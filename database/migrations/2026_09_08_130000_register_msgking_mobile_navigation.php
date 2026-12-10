<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('mobile_navigation_items')) {
            return;
        }
        DB::table('mobile_navigation_items')->updateOrInsert(['code' => 'more_msgking'], [
            'surface' => 'more', 'section' => 'My Work', 'title' => 'Bulk WhatsApp', 'employee_title' => 'WhatsApp Campaigns',
            'subtitle' => 'Cloud inbox, bulk delivery and reports', 'employee_subtitle' => 'Campaign tools allowed for your role',
            'route' => '/whatsapp/msgking', 'icon' => 'campaign', 'permission_codes' => json_encode(['whatsapp.view']),
            'match_all_permissions' => false, 'sort_order' => 35, 'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        if (Schema::hasTable('mobile_navigation_items')) {
            DB::table('mobile_navigation_items')->where('code', 'more_msgking')->delete();
        }
    }
};
