<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\Actions\Tenant\InviteEmployeeAction;
use App\Actions\Tenant\SaveRoleAction;
use App\Services\Auth\RbacService;
use App\Services\Auth\WebTenantAccessService;
use App\Services\WebParity\BusinessRecordsService;
use App\Services\WebParity\WorkspaceReportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class TeamAccessController
{
    public function __construct(private readonly WebTenantAccessService $access, private readonly InviteEmployeeAction $inviteAction, private readonly SaveRoleAction $roleAction) {}

    public function index(Request $r)
    {
        $c = $this->access->authorize($r->user(), 'employees.view');
        $employees = DB::table('business_user')->join('users', 'users.id', '=', 'business_user.user_id')->leftJoin('roles', 'roles.id', '=', 'business_user.role_id')->leftJoin('employee_profiles', fn ($j) => $j->on('employee_profiles.user_id', '=', 'users.id')->where('employee_profiles.business_id', $c->business_id))->where('business_user.business_id', $c->business_id)->select('users.id', 'users.public_id', 'users.name', 'users.email', 'users.mobile', 'roles.name as role', 'employee_profiles.designation', 'business_user.employment_status as member_status')->paginate(15);
        $invitations = DB::table('employee_invitations')->leftJoin('roles', 'roles.id', '=', 'employee_invitations.role_id')->where('employee_invitations.business_id', $c->business_id)->latest('employee_invitations.id')->get(['employee_invitations.*', 'roles.name as role_name'])->map(fn ($i) => tap($i, fn ($x) => $x->display_status = $x->accepted_at ? 'accepted' : (($x->expires_at && now()->greaterThan($x->expires_at)) ? 'expired' : $x->status)));

        return view('admin.team-access.employee-list', compact('employees', 'invitations'));
    }

    public function invite(Request $r)
    {
        $c = $this->access->authorize($r->user(), 'employees.manage');
        $roles = RbacService::tenantRoles($c->business_id)->where('is_active', true)->whereNotIn('code', ['business_owner', 'owner'])->orderBy('name')->get();
        $branches = DB::table('branches')->where('business_id', $c->business_id)->whereNull('deleted_at')->orderBy('name')->get();
        $departments = DB::table('departments')->where('business_id', $c->business_id)->get();

        return view('admin.team-access.invite-employee', compact('roles', 'branches', 'departments'));
    }

    public function sendInvitation(Request $r)
    {
        $c = $this->access->authorize($r->user(), 'employees.manage');
        // The role must be one offered on the form and each branch must belong to this business: a wrong pick shows next to its box.
        $roleIds = RbacService::tenantRoles($c->business_id)->where('is_active', true)->whereNotIn('code', ['business_owner', 'owner'])->pluck('id')->all();
        $d = $r->validate(['name' => ['required', 'regex:/^[\pL\s.\'-]+$/u', 'max:30'], 'designation' => ['nullable', 'string', 'max:20'], 'email' => ['required', 'email', 'max:40'], 'mobile' => ['nullable', 'digits:10'],
            'role_id' => ['required', 'integer', Rule::in($roleIds)], 'branch_ids' => ['nullable', 'array'],
            'branch_ids.*' => ['integer', 'distinct', Rule::exists('branches', 'id')->where('business_id', $c->business_id)->whereNull('deleted_at')]], [
                'name.required' => 'Please enter the staff member\'s name.', 'name.regex' => 'Use only letters, spaces, dots and hyphens in the name.', 'name.max' => 'The name is too long. Keep it under 30 letters.',
                'designation.max' => 'The job title is too long. Keep it under 20 letters.',
                'email.required' => 'Please enter their email address. The invitation is sent there.', 'email.email' => 'Enter a valid email address, like name@example.com.', 'email.max' => 'The email address is too long. Keep it under 40 letters.',
                'mobile.digits' => 'Enter a 10-digit mobile number.',
                'role_id.required' => 'Please choose a role.', 'role_id.integer' => 'Please choose a role from the list.', 'role_id.in' => 'Please choose a role from the list.',
                'branch_ids.array' => 'Please choose branches from the list.', 'branch_ids.*.integer' => 'Please choose branches from the list.', 'branch_ids.*.distinct' => 'Please choose each branch only once.', 'branch_ids.*.exists' => 'Please choose branches from the list.',
            ]);
        $invite = $this->inviteAction->execute($c->business_id, $r->user()->id, $d);

        return redirect()->route('admin.team-access.employee-list')->with('success', $invite->status === 'failed' ? 'Invitation saved; email delivery failed and can be retried.' : 'Invitation email sent.');
    }

    public function show(Request $r, int $id)
    {
        $c = $this->access->authorize($r->user(), 'employees.view');
        $employee = $this->member($c->business_id, $id);
        $profile = DB::table('employee_profiles')->where(['business_id' => $c->business_id, 'user_id' => $id])->first();
        $branches = DB::table('branch_user')->join('branches', 'branches.id', '=', 'branch_user.branch_id')->where('branch_user.user_id', $id)->where('branches.business_id', $c->business_id)->whereNull('branches.deleted_at')->orderBy('branches.name')->get(['branches.name', 'branches.code', 'branch_user.is_primary']);
        $isOwner = (int) DB::table('businesses')->where('id', $c->business_id)->value('owner_user_id') === $id;
        $activity = $this->recentActivity($c->business_id, $id);

        return view('admin.team-access.employee-details', compact('employee', 'profile', 'branches', 'isOwner', 'activity'));
    }

    public function edit(Request $r, int $id)
    {
        $c = $this->access->authorize($r->user(), 'employees.manage');
        $employee = $this->member($c->business_id, $id);
        $profile = DB::table('employee_profiles')->where(['business_id' => $c->business_id, 'user_id' => $id])->first();
        $roles = RbacService::tenantRoles($c->business_id)->where('is_active', true)->whereNotIn('code', ['business_owner', 'owner'])->orderBy('name')->get();

        return view('admin.team-access.edit-employee', compact('employee', 'profile', 'roles'));
    }

    public function update(Request $r, int $id)
    {
        $c = $this->access->authorize($r->user(), 'employees.manage');
        $this->member($c->business_id, $id);
        $d = $r->validate(['name' => ['required', 'regex:/^[\pL\pM .\'-]+$/u', 'max:30'], 'email' => ['required', 'email', 'max:190', 'unique:users,email,'.$id], 'mobile' => ['nullable', 'digits:10', 'unique:users,mobile,'.$id], 'designation' => ['nullable', 'string', 'max:20'], 'role_id' => ['required', 'integer'], 'employment_status' => ['required', 'in:active,inactive,suspended']]);
        // SECURITY FIX: a user account is global (it can belong to other businesses too) and its
        // email/mobile are its login keys. Before this, anyone with employees.manage could change the
        // owner's or any member's email/mobile here and then log in as them - even into the other
        // businesses that person owns or works for.
        $rbac = app(\App\Services\Auth\RbacService::class);
        $actorIsAdmin = $rbac->isBusinessAdmin((int) $r->user()->id, (int) $c->business_id);
        abort_if((int) DB::table('businesses')->where('id', $c->business_id)->value('owner_user_id') === $id, 403, 'The business owner cannot be edited here.');
        abort_if($rbac->isBusinessAdmin($id, (int) $c->business_id) && ! $actorIsAdmin, 403, 'Only the owner or an admin can edit an admin.');
        $target = DB::table('users')->where('id', $id)->first(['email', 'mobile', 'platform_role']);
        $emailChanged = strtolower((string) $d['email']) !== strtolower((string) $target->email);
        $mobileChanged = (string) ($d['mobile'] ?? '') !== (string) ($target->mobile ?? '');
        if ($emailChanged || $mobileChanged) {
            $usedElsewhere = $target->platform_role === 'super_admin'
                || DB::table('businesses')->where('owner_user_id', $id)->exists()
                || DB::table('business_user')->where('user_id', $id)->where('business_id', '!=', $c->business_id)->exists();
            if (! $actorIsAdmin || $usedElsewhere) {
                return back()->withInput()->withErrors(['email' => $usedElsewhere
                    ? 'This person also uses Dhanode with another business, so only they can change their email or mobile from their own profile.'
                    : 'Only the owner or an admin can change a member\'s email or mobile.']);
            }
        }
        $assignedRole = RbacService::tenantRoles($c->business_id)->where('id', $d['role_id'])->where('is_active', true)->whereNotIn('code', ['business_owner', 'owner'])->first();
        abort_unless($assignedRole, 422, 'Selected role is unavailable.');
        app(\App\Services\Auth\RbacService::class)->assertAssignableRole($assignedRole, (int) $c->business_id, (int) $r->user()->id);
        $wasActive = DB::table('business_user')->where(['business_id' => $c->business_id, 'user_id' => $id])->value('employment_status') === 'active';
        if (! $wasActive && $d['employment_status'] === 'active') {
            // Monthly Bundle: switching a login back on counts against the account's user limit.
            app(\App\Services\Billing\AccountLimits::class)->assertCanAdd((int) $c->business_id, 'users', 1, 'employment_status');
        }
        DB::transaction(function () use ($c, $id, $d, $emailChanged, $mobileChanged) {
            $userUpdate = ['name' => $d['name'], 'email' => strtolower($d['email']), 'mobile' => $d['mobile'] ?? null, 'updated_at' => now()];
            if ($emailChanged) {
                $userUpdate['email_verified_at'] = null;
            }
            if ($mobileChanged) {
                $userUpdate['mobile_verified_at'] = null;
            }
            DB::table('users')->where('id', $id)->update($userUpdate);
            if ($emailChanged || $mobileChanged) {
                // Old sessions/tokens of that member end; they sign in again with the new details.
                DB::table('personal_access_tokens')->where('tokenable_type', \App\Models\User::class)->where('tokenable_id', $id)->delete();
                DB::table('api_refresh_tokens')->where('user_id', $id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
            }
            DB::table('business_user')->where(['business_id' => $c->business_id, 'user_id' => $id])->update(['role_id' => $d['role_id'], 'employment_status' => $d['employment_status'], 'updated_at' => now()]);
            DB::table('employee_profiles')->updateOrInsert(['business_id' => $c->business_id, 'user_id' => $id], [
                'employee_code' => 'EMP-'.str_pad((string) $id, 6, '0', STR_PAD_LEFT),
                'designation' => $d['designation'] ?? null, 'availability_status' => 'available',
                'status' => $d['employment_status'] === 'active' ? 'active' : 'inactive',
                'created_at' => now(), 'updated_at' => now(),
            ]);
        });

        return back()->with('success', 'Member updated.');
    }

    public function roles(Request $r)
    {
        $c = $this->access->authorize($r->user(), 'roles.view');
        $roles = RbacService::tenantRoles($c->business_id)->orderByDesc('is_system')->orderBy('name')->get();

        return view('admin.team-access.roles', compact('roles'));
    }

    public function createRole(Request $r)
    {
        $this->access->authorize($r->user(), 'roles.manage');
        $permissions = RbacService::tenantPermissions()->get()->groupBy('module');

        return view('admin.team-access.role-permissions', ['role' => null, 'permissions' => $permissions]);
    }

    public function storeRole(Request $r)
    {
        $c = $this->access->authorize($r->user(), 'roles.manage');
        $d = $this->roleData($r);
        $this->roleAction->execute($c->business_id, $d);

        return redirect()->route('admin.team-access.roles')->with('success', 'Custom role created.');
    }

    public function rolePermissions(Request $r, int $roleId)
    {
        $c = $this->access->authorize($r->user(), 'roles.view');
        $role = RbacService::tenantRoles($c->business_id)->where('id', $roleId)->first();
        abort_unless($role, 404);
        $permissions = RbacService::tenantPermissions()->get()->groupBy('module');
        // The owner and the admin can do everything. Their access does not come from single permission rows.
        $selected = $role->is_system && in_array($role->code, ['business_owner', 'owner', 'business_admin', 'admin'], true)
            ? $permissions->flatten()->pluck('id')->all()
            : DB::table('permission_role')->where('role_id', $roleId)->pluck('permission_id')->all();

        return view('admin.team-access.role-permissions', compact('role', 'permissions', 'selected'));
    }

    public function updateRole(Request $r, int $roleId)
    {
        $c = $this->access->authorize($r->user(), 'roles.manage');
        $role = DB::table('roles')->where('id', $roleId)->first();
        abort_if(! $role || $role->is_system || $role->business_id != $c->business_id, 422, 'System roles are fixed.');
        $this->roleAction->execute($c->business_id, $this->roleData($r), $roleId);

        return back()->with('success', 'Role permissions updated.');
    }

    public function userOverrides(Request $r, int $userId)
    {
        $c = $this->access->authorize($r->user(), 'roles.manage');
        $this->member($c->business_id, $userId);
        $permissions = RbacService::tenantPermissions()->get();
        $overrides = DB::table('user_permission_overrides')->where(['business_id' => $c->business_id, 'user_id' => $userId])->get()->keyBy(fn ($o) => $o->permission_id.'-'.($o->branch_id ?? 0));
        $branches = DB::table('branches')->where('business_id', $c->business_id)->get();

        return view('admin.team-access.user-permission-overrides', compact('overrides', 'userId', 'permissions', 'branches'));
    }

    public function saveUserOverrides(Request $r, int $userId)
    {
        $c = $this->access->authorize($r->user(), 'roles.manage');
        $this->member($c->business_id, $userId);
        $d = $r->validate(['overrides' => ['nullable', 'array'], 'overrides.*.permission_id' => ['required', 'integer', 'exists:permissions,id'], 'overrides.*.effect' => ['required', 'in:inherit,allow,deny'], 'overrides.*.branch_id' => ['nullable', 'integer']]);
        DB::transaction(function () use ($c, $userId, $d, $r) {
            DB::table('user_permission_overrides')->where(['business_id' => $c->business_id, 'user_id' => $userId])->delete();
            foreach ($d['overrides'] ?? [] as $o) {
                DB::table('user_permission_overrides')->insert(['business_id' => $c->business_id, 'user_id' => $userId, 'permission_id' => $o['permission_id'], 'effect' => $o['effect'], 'branch_id' => $o['branch_id'] ?? null, 'created_by' => $r->user()->id, 'created_at' => now(), 'updated_at' => now()]);
            }
        });

        return back()->with('success', 'User overrides saved.');
    }

    public function departments(Request $r)
    {
        $c = $this->access->authorize($r->user(), 'employees.view');
        $departments = DB::table('departments')->where('business_id', $c->business_id)->get();

        return view('admin.team-access.departments', compact('departments'));
    }

    public function availability(Request $r)
    {
        return app(WorkspaceReportService::class)->show('availability');
    }

    public function schedules(Request $r)
    {
        $c = $this->access->authorize($r->user(), 'employees.view');

        return app(BusinessRecordsService::class)->schedules((int) $c->business_id);
    }

    public function performance(Request $r)
    {
        return app(ReportsController::class)->performanceReview($r);
    }

    public function ratings(Request $r)
    {
        return app(WorkspaceReportService::class)->show('ratings');
    }

    public function invitationStatus(Request $r)
    {
        $c = $this->access->authorize($r->user(), 'employees.view');
        $invitations = DB::table('employee_invitations')->where('business_id', $c->business_id)->latest()->get();

        return view('admin.team-access.invitation-status', compact('invitations'));
    }

    private function member(int $businessId, int $userId): object
    {
        $m = DB::table('business_user')->join('users', 'users.id', '=', 'business_user.user_id')->leftJoin('roles', 'roles.id', '=', 'business_user.role_id')->where(['business_user.business_id' => $businessId, 'users.id' => $userId])->first(['users.*', 'business_user.role_id', 'business_user.employment_status', 'roles.name as role']);
        abort_unless($m, 404);

        return $m;
    }

    /** The last 10 things this person did in this business: lead work and saved changes. Lead names are not shown. */
    private function recentActivity(int $businessId, int $userId)
    {
        $leads = DB::table('lead_activities')->where('business_id', $businessId)->where('actor_user_id', $userId)->latest('id')->limit(10)
            ->get(['activity_type', 'subject', 'created_at'])
            ->map(fn ($row) => (object) ['what' => $row->subject ?: Str::headline((string) $row->activity_type), 'area' => 'Leads', 'at' => $row->created_at]);
        $changes = DB::table('audit_logs')->where('business_id', $businessId)->where('user_id', $userId)->whereNotNull('event')->latest('id')->limit(10)
            ->get(['event', 'created_at'])
            ->map(fn ($row) => (object) ['what' => Str::headline(str_replace(['.', '_'], ' ', (string) $row->event)), 'area' => 'Account', 'at' => $row->created_at]);

        return $leads->concat($changes)->sortByDesc(fn ($row) => strtotime((string) $row->at) ?: 0)->take(10)->values();
    }

    private function roleData(Request $r): array
    {
        return $r->validate(['name' => ['required', 'string', 'max:120'], 'description' => ['nullable', 'string', 'max:1000'], 'scope_type' => ['required', 'in:business,branch'], 'permission_ids' => ['nullable', 'array'], 'permission_ids.*' => ['integer', 'distinct', 'exists:permissions,id']]);
    }
}
