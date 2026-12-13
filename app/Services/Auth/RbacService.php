<?php

namespace App\Services\Auth;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class RbacService
{
    /** Roles of the Dhanode platform team. A business must never see, open or assign them. */
    private const PLATFORM_ROLES = ['super_admin', 'platform_support'];

    /** Roles a business may see: the common business roles and its own custom roles. */
    public static function tenantRoles(int $businessId): Builder
    {
        return DB::table('roles')->whereNotIn('roles.code', self::PLATFORM_ROLES)
            ->where(fn ($q) => $q->whereNull('roles.scope_type')->orWhere('roles.scope_type', '!=', 'platform'))
            ->where(fn ($q) => $q->whereNull('roles.business_id')->orWhere('roles.business_id', $businessId));
    }

    /** Permissions a business may give: everything except platform administration. */
    public static function tenantPermissions(): Builder
    {
        return DB::table('permissions')->where('permissions.code', 'not like', 'platform%')->where('permissions.code', 'not like', 'super%')
            ->orderBy('permissions.module')->orderBy('permissions.name');
    }

    public function effectivePermissions(
        int $userId,
        int $businessId,
        int $roleId,
        ?int $branchId = null
    ): array {
        $permissions = DB::table('permission_role')
            ->join('permissions', 'permissions.id', '=', 'permission_role.permission_id')
            ->where('permission_role.role_id', $roleId)
            ->pluck('permissions.code')
            ->all();

        $isSystemRole = (bool) DB::table('roles')->where('id', $roleId)->value('is_system');
        $roleOverrides = $isSystemRole ? collect() : DB::table('business_role_permission_overrides')
            ->join('permissions', 'permissions.id', '=', 'business_role_permission_overrides.permission_id')
            ->where('business_role_permission_overrides.business_id', $businessId)
            ->where('business_role_permission_overrides.role_id', $roleId)
            ->get(['permissions.code', 'business_role_permission_overrides.effect']);
        foreach ($roleOverrides->where('effect', 'allow') as $override) {
            $permissions[] = $override->code;
        }
        $roleDenied = $roleOverrides->where('effect', 'deny')->pluck('code')->all();
        $permissions = array_diff($permissions, $roleDenied);

        $overrides = DB::table('user_permission_overrides')
            ->join('permissions', 'permissions.id', '=', 'user_permission_overrides.permission_id')
            ->where('user_permission_overrides.business_id', $businessId)
            ->where('user_permission_overrides.user_id', $userId)
            ->where(function ($query): void {
                $query->whereNull('user_permission_overrides.expires_at')
                    ->orWhere('user_permission_overrides.expires_at', '>', now());
            })
            ->where(function ($query) use ($branchId): void {
                $query->whereNull('user_permission_overrides.branch_id');
                if ($branchId) {
                    $query->orWhere('user_permission_overrides.branch_id', $branchId);
                }
            })
            ->get(['permissions.code', 'user_permission_overrides.effect']);

        foreach ($overrides->where('effect', 'allow') as $override) {
            $permissions[] = $override->code;
        }
        $denied = $overrides->where('effect', 'deny')->pluck('code')->all();

        return array_values(array_unique(array_diff($permissions, $denied)));
    }

    /**
     * SECURITY FIX: stops privilege escalation through invites / role edits. The owner role can be
     * given only by the real business owner, and the admin role (which gets every permission) only by
     * the owner or an admin. Before this, anyone with employees.manage (e.g. a branch manager) could
     * invite a new account as business_admin or business_owner and take full control of the business.
     */
    public function assertAssignableRole(object $role, int $businessId, int $actorUserId): void
    {
        $code = (string) $role->code;
        abort_if(in_array($code, self::PLATFORM_ROLES, true) || ($role->scope_type ?? null) === 'platform', 422, 'This role cannot be assigned.');
        if (in_array($code, ['business_owner', 'owner'], true)) {
            $isRealOwner = DB::table('businesses')->where('id', $businessId)->where('owner_user_id', $actorUserId)->exists()
                || DB::table('users')->where('id', $actorUserId)->value('platform_role') === 'super_admin';
            abort_unless($isRealOwner, 403, 'Only the business owner can give the owner role.');

            return;
        }
        if (in_array($code, ['business_admin', 'admin'], true)) {
            abort_unless($this->isBusinessAdmin($actorUserId, $businessId), 403, 'Only the business owner or an admin can assign the admin role.');
        }
    }

    public function isBusinessAdmin(int $userId, int $businessId): bool
    {
        if (DB::table('users')->where('id', $userId)->value('platform_role') === 'super_admin') {
            return true;
        }
        if (DB::table('businesses')->where('id', $businessId)->where('owner_user_id', $userId)->exists()) {
            return true;
        }

        return DB::table('business_user')->join('roles', 'roles.id', '=', 'business_user.role_id')
            ->where('business_user.business_id', $businessId)->where('business_user.user_id', $userId)
            ->where('business_user.employment_status', 'active')->where('roles.is_system', true)
            ->whereIn('roles.code', ['business_owner', 'owner', 'business_admin', 'admin'])->exists();
    }

    public function allows(array $permissions, string $required): bool
    {
        if (in_array('*', $permissions, true) || in_array($required, $permissions, true)) {
            return true;
        }

        [$module, $action] = array_pad(explode('.', $required, 2), 2, null);
        if (in_array($module.'.manage', $permissions, true)) {
            return true;
        }

        return $action === 'view'
            && (
                in_array($module.'.create', $permissions, true)
                || in_array($module.'.update', $permissions, true)
                || in_array($module.'.delete', $permissions, true)
            );
    }
}
