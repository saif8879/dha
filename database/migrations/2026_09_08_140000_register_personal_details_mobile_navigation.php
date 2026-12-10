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

        DB::table('mobile_navigation_items')->updateOrInsert(
            ['code' => 'more_personal_details'],
            [
                'surface' => 'more',
                'section' => 'Account & Support',
                'title' => 'Personal Details',
                'employee_title' => 'Personal Details',
                'subtitle' => 'Name, email and mobile number',
                'employee_subtitle' => 'Manage your account information',
                'route' => '/more/personal-details',
                'icon' => 'person',
                'permission_codes' => null,
                'match_all_permissions' => false,
                'sort_order' => 295,
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]
        );
    }

    public function down(): void
    {
        if (Schema::hasTable('mobile_navigation_items')) {
            DB::table('mobile_navigation_items')
                ->where('code', 'more_personal_details')
                ->delete();
        }
    }
};
