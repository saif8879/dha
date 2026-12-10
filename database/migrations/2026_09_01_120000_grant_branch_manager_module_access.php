<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $roleIds = DB::table('roles')
            ->where('code', 'branch_manager')
            ->pluck('id');
        $permissionIds = DB::table('permissions')
            ->whereIn('code', [
                'analytics.view',
                'leads.view',
                'leads.manage',
                'employees.view',
                'employees.manage',
                'whatsapp.view',
                'whatsapp.manage',
            ])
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

    public function down(): void
    {
        // Permission assignments may predate this migration; keep them on rollback.
    }
};
