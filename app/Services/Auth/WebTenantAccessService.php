<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class WebTenantAccessService
{
    public function context(User $user, ?int $businessId = null, ?int $branchId = null): object
    {
        $businessId ??= (int) session('active_business_id');
        $membership = DB::table('business_user')->join('roles', 'roles.id', '=', 'business_user.role_id')
            ->where('business_user.user_id', $user->id)->where('business_user.business_id', $businessId)
            ->where('business_user.employment_status', 'active')->first([
                'business_user.id as membership_id', 'business_user.business_id', 'business_user.role_id',
                'roles.code as role_code', 'roles.is_system', 'roles.scope_type',
            ]);
        abort_unless($membership, 403, 'Active business membership required.');
        // A business suspended by the platform team is blocked on the web panel too.
        abort_if(DB::table('businesses')->where('id', $businessId)->value('status') === 'suspended', 403, 'This business is suspended. Please contact Dhanode support.');
        // Only the built-in (system) owner role counts as owner, never a custom role that copies its code.
        $membership->is_owner = (bool) DB::table('businesses')->where('id', $businessId)->where('owner_user_id', $user->id)->exists()
            || ((bool) $membership->is_system && in_array($membership->role_code, ['business_owner', 'owner'], true));
        $membership->branch_id = $branchId ?: (session('active_branch_id') ? (int) session('active_branch_id') : null);
        // The system business_admin/admin role gets full rights here too, the same as in the API.
        $isSystemAdmin = (bool) $membership->is_system && in_array($membership->role_code, ['business_admin', 'admin'], true);
        $membership->permissions = ($membership->is_owner || $isSystemAdmin) ? ['*'] : app(RbacService::class)->effectivePermissions($user->id, $businessId, $membership->role_id, $membership->branch_id);

        return $membership;
    }

    public function authorize(User $user, string $permission, ?int $businessId = null, ?int $branchId = null): object
    {
        $context = $this->context($user, $businessId, $branchId);
        abort_unless(app(RbacService::class)->allows($context->permissions, $permission), 403, 'Permission denied.');

        return $context;
    }

    public function owner(User $user, ?int $businessId = null): object
    {
        $context = $this->context($user, $businessId);
        abort_unless($context->is_owner, 403, 'Only the business owner can perform this action.');

        return $context;
    }
}
