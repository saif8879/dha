<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Services\Platform\PlatformAuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class RoleController extends Controller
{
    private const EDITABLE_SYSTEM_ROLES = [
        'branch_manager', 'sales_manager', 'sales_employee',
        'support_employee', 'marketing_employee', 'viewer',
    ];

    public function __construct(private readonly PlatformAuditLogger $audit) {}

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $roles = DB::table('roles')->leftJoin('businesses', 'businesses.id', '=', 'roles.business_id')->leftJoin('branches', 'branches.id', '=', 'roles.branch_id')->when($q, fn ($x) => $x->where('roles.name', 'like', "%{$q}%"))->select('roles.*', 'businesses.name as business_name', 'branches.name as branch_name')->selectSub(DB::table('permission_role')->selectRaw('count(*)')->whereColumn('permission_role.role_id', 'roles.id'), 'permission_count')->orderByDesc('roles.is_system')->orderBy('roles.name')->paginate(30)->withQueryString();
        $businesses = DB::table('businesses')->whereNull('deleted_at')->where('status', 'active')->orderBy('name')->get(['id', 'public_id', 'name']);
        $branches = DB::table('branches')->whereNull('deleted_at')->where('status', 'active')->orderBy('name')->get(['id', 'business_id', 'name', 'code']);
        $permissions = DB::table('permissions')->orderBy('module')->orderBy('name')->get()->groupBy('module');
        $systemEmployeeRoles = DB::table('roles')
            ->where('is_system', true)
            ->whereIn('code', self::EDITABLE_SYSTEM_ROLES)
            ->orderBy('name')
            ->get()
            ->map(function (object $role): object {
                $role->permission_ids = DB::table('permission_role')
                    ->where('role_id', $role->id)
                    ->pluck('permission_id')
                    ->map(fn ($id): int => (int) $id)
                    ->all();

                return $role;
            });

        return view('admin-panel.roles.index', compact('roles', 'businesses', 'branches', 'permissions', 'systemEmployeeRoles', 'q'));
    }

    public function store(Request $request)
    {
        $d = $request->validate(['name' => 'required|string|max:120', 'business_id' => 'required|exists:businesses,id', 'scope_type' => 'required|in:business,branch', 'branch_id' => 'nullable|required_if:scope_type,branch|exists:branches,id', 'permission_ids' => 'array', 'permission_ids.*' => 'integer|exists:permissions,id', 'reason' => 'required|string|min:10|max:500']);
        if ($d['scope_type'] === 'branch' && ! DB::table('branches')->where('id', $d['branch_id'])->where('business_id', $d['business_id'])->exists()) {
            return back()->withErrors(['branch_id' => 'Branch does not belong to selected business.'])->withInput();
        }DB::transaction(function () use ($request, $d) {
            $id = DB::table('roles')->insertGetId(['business_id' => $d['business_id'], 'branch_id' => $d['scope_type'] === 'branch' ? $d['branch_id'] : null, 'code' => Str::snake($d['name']).'_'.Str::lower(Str::random(5)), 'name' => $d['name'], 'is_system' => false, 'scope_type' => $d['scope_type'], 'is_active' => true, 'created_at' => now(), 'updated_at' => now()]);
            foreach ($d['permission_ids'] ?? [] as $p) {
                DB::table('permission_role')->insert(['role_id' => $id, 'permission_id' => $p]);
            }$this->audit->record($request, 'platform.role.created', 'Role', $id, [], ['name' => $d['name'], 'business_id' => $d['business_id'], 'branch_id' => $d['branch_id'] ?? null, 'permission_ids' => $d['permission_ids'] ?? []], $d['reason']);
        });

        return back()->with('success', 'Custom role created and audited.');
    }

    public function updateSystemPermissions(Request $request, int $role)
    {
        $data = $request->validate([
            'permission_ids' => ['nullable', 'array'],
            'permission_ids.*' => ['integer', 'distinct', 'exists:permissions,id'],
            'reason' => ['required', 'string', 'min:10', 'max:500'],
        ]);
        $selected = collect($data['permission_ids'] ?? [])->map(fn ($id): int => (int) $id)->unique()->values();

        DB::transaction(function () use ($request, $role, $selected, $data): void {
            $systemRole = DB::table('roles')->where('id', $role)->lockForUpdate()->first();
            abort_unless(
                $systemRole && $systemRole->is_system && in_array($systemRole->code, self::EDITABLE_SYSTEM_ROLES, true),
                404
            );
            $before = DB::table('permission_role')->where('role_id', $role)->pluck('permission_id')->map(fn ($id): int => (int) $id)->all();
            DB::table('permission_role')->where('role_id', $role)->delete();
            foreach ($selected as $permissionId) {
                DB::table('permission_role')->insert([
                    'role_id' => $role,
                    'permission_id' => $permissionId,
                ]);
            }
            $this->audit->record(
                $request,
                'platform.system_role.permissions_updated',
                'Role',
                $role,
                ['permission_ids' => $before],
                ['permission_ids' => $selected->all(), 'role_code' => $systemRole->code],
                $data['reason']
            );
        });

        return back()->with('success', 'Employee role permissions updated. Active users receive them on refresh.');
    }
}
