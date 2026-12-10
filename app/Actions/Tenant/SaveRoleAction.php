<?php

namespace App\Actions\Tenant;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class SaveRoleAction
{
    public function execute(int $businessId, array $data, ?int $roleId = null): int
    {
        return DB::transaction(function () use ($businessId, $data, $roleId) {
            if ($roleId) {
                $role = DB::table('roles')->where('id', $roleId)->where('business_id', $businessId)->lockForUpdate()->first();
                abort_unless($role, 404);
                abort_if($role->is_system, 422, 'System roles are fixed.');
                DB::table('roles')->where('id', $roleId)->update(['name' => $data['name'], 'description' => $data['description'] ?? null, 'scope_type' => $data['scope_type'], 'updated_at' => now()]);
            } else {
                $roleId = DB::table('roles')->insertGetId(['business_id' => $businessId, 'code' => 'custom_'.Str::slug($data['name'], '_').'_'.Str::lower(Str::random(5)), 'name' => $data['name'], 'description' => $data['description'] ?? null, 'is_system' => false, 'scope_type' => $data['scope_type'], 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
            }
            DB::table('permission_role')->where('role_id', $roleId)->delete();
            foreach (array_unique(array_map('intval', $data['permission_ids'] ?? [])) as $permissionId) {
                DB::table('permission_role')->insert(['role_id' => $roleId, 'permission_id' => $permissionId]);
            }

            return $roleId;
        });
    }
}
