<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $roleIds = DB::table('roles')
            ->whereIn('code', ['business_owner', 'owner', 'branch_manager'])
            ->pluck('id');
        $permissionIds = DB::table('permissions')
            ->whereIn('code', ['videos.view', 'videos.create'])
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
        // Keep explicit role changes made by administrators after this migration.
    }
};
