<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class RoleController extends Controller
{
    public function getBusinessesRoles(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $roles = DB::table('roles')->where('is_active', true)
            ->where(function ($q) use ($business): void { $q->whereNull('business_id')->orWhere('business_id', $business->id); })
            ->select('roles.*')
            ->addSelect(['branch_name' => DB::table('branches')->select('name')->whereColumn('branches.id', 'roles.branch_id')->limit(1), 'branch_public_id' => DB::table('branches')->select('public_id')->whereColumn('branches.id', 'roles.branch_id')->limit(1)])
            ->selectSub(DB::table('permission_role')->selectRaw('count(*)')->whereColumn('permission_role.role_id', 'roles.id'), 'permission_count')
            ->selectSub(DB::table('business_user')->selectRaw('count(*)')->whereColumn('business_user.role_id', 'roles.id')->where('business_user.business_id', $business->id)->where('business_user.employment_status', 'active'), 'user_count')
            ->orderByDesc('is_system')->orderBy('name')->get();
        $roles->transform(function ($role) use ($business) {
            $base = DB::table('permission_role')
                ->where('role_id', $role->id)
                ->pluck('permission_id')
                ->all();
            $overrides = $role->is_system ? collect() : DB::table('business_role_permission_overrides')
                ->where('business_id', $business->id)
                ->where('role_id', $role->id)
                ->get(['permission_id', 'effect']);
            $selected = array_values(array_unique(array_merge(
                array_diff($base, $overrides->where('effect', 'deny')->pluck('permission_id')->all()),
                $overrides->where('effect', 'allow')->pluck('permission_id')->all()
            )));
            $role->permission_ids = $selected;
            $role->permissions = DB::table('permissions')
                ->whereIn('id', $selected)
                ->orderBy('code')
                ->pluck('code')
                ->all();
            $role->permission_count = count($selected);
            return $role;
        });
        return ApiResponse::success($roles, 'Roles loaded');
    }

    public function createBusinessesRoles(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'], 'description' => ['nullable', 'string', 'max:500'],
            'scope_type' => ['required', 'in:business,branch'], 'permission_ids' => ['nullable', 'array'],
            'branch_id' => ['nullable', 'string', 'max:26', 'required_if:scope_type,branch'],
            'permission_ids.*' => ['integer', 'distinct', 'exists:permissions,id'],
        ]);
        $code = Str::snake(Str::lower($data['name']));
        // SECURITY (second pass): a custom role may not take a built-in owner/admin code
        // (a custom role called "Owner" was treated as the business owner on the web panel).
        abort_if(
            in_array($code, ['business_owner', 'owner', 'business_admin', 'admin', 'super_admin'], true)
                || DB::table('roles')->whereNull('business_id')->where('code', $code)->exists(),
            422,
            'This role name is reserved. Choose a different name.'
        );
        $branchId = $data['scope_type'] === 'branch' ? DB::table('branches')->where('business_id', $business->id)->where('public_id', $data['branch_id'])->whereNull('deleted_at')->value('id') : null;
        abort_if($data['scope_type'] === 'branch' && ! $branchId, 422, 'Select a valid branch for this role.');
        abort_if(DB::table('roles')->where('business_id', $business->id)->where('code', $code)->exists(), 422, 'A role with this name already exists.');
        $roleId = DB::transaction(function () use ($business, $data, $code, $branchId): int {
            $id = DB::table('roles')->insertGetId(['business_id' => $business->id, 'branch_id' => $branchId, 'code' => $code, 'name' => $data['name'], 'description' => $data['description'] ?? null, 'is_system' => false, 'scope_type' => $data['scope_type'], 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
            foreach ($data['permission_ids'] ?? [] as $permissionId) DB::table('permission_role')->insert(['role_id' => $id, 'permission_id' => $permissionId]);
            return $id;
        });
        $role = DB::table('roles')->where('roles.id', $roleId)
            ->leftJoin('branches', 'branches.id', '=', 'roles.branch_id')
            ->select('roles.*', 'branches.public_id as branch_public_id', 'branches.name as branch_name')
            ->first();
        return ApiResponse::success($role, 'Custom role created', 201);
    }

    public function getPermissions(Request $request): Response
    {
        return ApiResponse::success(DB::table('permissions')->orderBy('module')->orderBy('name')->get()->groupBy('module')->map(fn ($items, $module) => ['module' => $module, 'permissions' => $items->values()])->values(), 'Permissions loaded');
    }
    public function getBusinessesRoles2(Request $request): Response
    {
        $roleId = (int) $request->route('role');
        $response = $this->getBusinessesRoles($request);
        $role = collect($response->getData(true)['data'] ?? [])
            ->firstWhere('id', $roleId);
        abort_unless($role, 404, 'Role not found.');
        return ApiResponse::success($role, 'Role loaded');
    }

    public function updateBusinessesRoles(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $role = DB::table('roles')
            ->where('id', (int) $request->route('role'))
            ->where(function ($query) use ($business): void {
                $query->whereNull('business_id')->orWhere('business_id', $business->id);
            })
            ->first();
        abort_unless($role, 404, 'Role not found.');
        abort_if($role->is_system, 422, 'Common system roles are fixed. Create a custom role for different permissions.');

        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'scope_type' => ['sometimes', 'in:business,branch'],
            'branch_id' => ['nullable', 'string', 'max:26', 'required_if:scope_type,branch'],
            'permission_ids' => ['required', 'array'],
            'permission_ids.*' => ['integer', 'distinct', 'exists:permissions,id'],
        ]);
        $selected = array_map('intval', $data['permission_ids']);
        $scopeType = $data['scope_type'] ?? $role->scope_type;
        $branchId = $scopeType === 'branch'
            ? (filled($data['branch_id'] ?? null)
                ? DB::table('branches')->where('business_id', $business->id)->where('public_id', $data['branch_id'])->whereNull('deleted_at')->value('id')
                : $role->branch_id)
            : null;
        abort_if($scopeType === 'branch' && ! $branchId, 422, 'Select a valid branch for this role.');

        DB::transaction(function () use ($role, $data, $selected, $scopeType, $branchId): void {
                DB::table('roles')->where('id', $role->id)->update([
                    'name' => $data['name'] ?? $role->name,
                    'description' => $data['description'] ?? $role->description,
                    'scope_type' => $scopeType, 'branch_id' => $branchId,
                    'updated_at' => now(),
                ]);
                DB::table('permission_role')->where('role_id', $role->id)->delete();
                foreach ($selected as $permissionId) {
                    DB::table('permission_role')->insert([
                        'role_id' => $role->id,
                        'permission_id' => $permissionId,
                    ]);
                }
        });

        return $this->getBusinessesRoles2($request);
    }

    public function deleteBusinessesRoles(Request $request): Response
    {
        $business = $request->attributes->get('business');
        $role = DB::table('roles')
            ->where('id', (int) $request->route('role'))
            ->where('business_id', $business->id)
            ->where('is_system', false)
            ->first();
        abort_unless($role, 404, 'Custom role not found.');
        abort_if(
            DB::table('business_user')
                ->where('business_id', $business->id)
                ->where('role_id', $role->id)
                ->where('employment_status', 'active')
                ->exists(),
            422,
            'Reassign active users before deleting this role.'
        );
        DB::table('roles')->where('id', $role->id)->update([
            'is_active' => false,
            'updated_at' => now(),
        ]);
        return ApiResponse::success(null, 'Role deleted');
    }
}
