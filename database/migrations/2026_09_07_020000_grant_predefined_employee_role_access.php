<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $permissionMatrix = [
            'branch_manager' => [
                'analytics.view', 'dashboard.view', 'leads.view', 'leads.manage',
                'customers.view', 'employees.view', 'employees.manage',
                'whatsapp.view', 'whatsapp.manage',
            ],
            'sales_manager' => [
                'dashboard.view', 'analytics.view', 'reports.view',
                'leads.view', 'customers.view', 'employees.view', 'whatsapp.view',
            ],
            'sales_employee' => [
                'dashboard.view', 'leads.view', 'customers.view', 'whatsapp.view',
            ],
            'support_employee' => [
                'dashboard.view', 'leads.view', 'customers.view', 'whatsapp.view',
            ],
            'marketing_employee' => [
                'dashboard.view', 'analytics.view', 'reports.view', 'leads.view',
                'customers.view', 'meta.view', 'images.view', 'videos.view', 'content.view',
            ],
            'viewer' => [
                'dashboard.view', 'analytics.view', 'reports.view',
                'leads.view', 'customers.view',
            ],
        ];

        foreach ($permissionMatrix as $roleCode => $permissionCodes) {
            $roleIds = DB::table('roles')
                ->where('is_system', true)
                ->where('code', $roleCode)
                ->pluck('id');
            $permissionIds = DB::table('permissions')
                ->whereIn('code', $permissionCodes)
                ->pluck('id');

            foreach ($roleIds as $roleId) {
                foreach ($permissionIds as $permissionId) {
                    DB::table('permission_role')->insertOrIgnore([
                        'role_id' => $roleId,
                        'permission_id' => $permissionId,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        // Preserve role access because existing businesses may rely on it.
    }
};
