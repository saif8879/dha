<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\Actions\Tenant\CreateBranchAction;
use App\Services\Auth\WebTenantAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BranchesController
{
    public function __construct(private readonly WebTenantAccessService $access, private readonly CreateBranchAction $branches) {}

    public function index(Request $r)
    {
        $c = $this->access->authorize($r->user(), 'branches.view');
        $branches = DB::table('branches')
            ->leftJoin('users as managers', 'managers.id', '=', 'branches.manager_user_id')
            ->where('branches.business_id', $c->business_id)
            ->whereNull('branches.deleted_at')
            ->select('branches.*', 'managers.name as manager_name')
            ->selectSub(DB::table('branch_user')->selectRaw('count(*)')->whereColumn('branch_user.branch_id', 'branches.id'), 'employee_count')
            ->paginate(15);

        return view('admin.branches.branch-list', compact('branches'));
    }

    public function create(Request $r)
    {
        $c = $this->access->owner($r->user());

        return view('admin.branches.create-branch', ['employees' => $this->employeeOptions($c->business_id), 'address' => null]);
    }

    public function store(Request $r)
    {
        $c = $this->access->owner($r->user());
        $d = $this->validated($r, $c->business_id);
        DB::transaction(function () use ($r, $c, $d) {
            $id = $this->branches->execute($c->business_id, $r->user()->id, $d);
            $this->saveManagerAndAddress($r, $c->business_id, $id, $d);
        });

        return redirect()->route('admin.branches.branch-list')->with('success', 'Branch created with a generated code.');
    }

    public function show(Request $r, int $id)
    {
        $c = $this->access->authorize($r->user(), 'branches.view');
        $branch = $this->branch($c->business_id, $id);
        $team = DB::table('branch_user')->join('users', 'users.id', '=', 'branch_user.user_id')->join('business_user', 'business_user.id', '=', 'branch_user.business_user_id')->leftJoin('roles', 'roles.id', '=', 'business_user.role_id')->where('branch_user.branch_id', $id)->get(['users.id', 'users.name', 'users.email', 'users.mobile', 'roles.name as role']);

        $address = DB::table('branch_addresses')->where('branch_id', $id)->orderByDesc('is_primary')->first();
        $manager = $branch->manager_user_id ? DB::table('users')->where('id', $branch->manager_user_id)->value('name') : null;

        return view('admin.branches.branch-details', compact('branch', 'team', 'address', 'manager'));
    }

    public function edit(Request $r, int $id)
    {
        $c = $this->access->owner($r->user());
        $branch = $this->branch($c->business_id, $id);

        return view('admin.branches.edit-branch', ['branch' => $branch, 'employees' => $this->employeeOptions($c->business_id), 'address' => DB::table('branch_addresses')->where('branch_id', $id)->orderByDesc('is_primary')->first()]);
    }

    public function update(Request $r, int $id)
    {
        $c = $this->access->owner($r->user());
        $d = $this->validated($r, $c->business_id);
        $branch = $this->branch($c->business_id, $id);
        DB::transaction(function () use ($r, $c, $d, $id, $branch) {
            // The form has no description field, so the saved one stays.
            $this->branches->update($c->business_id, $id, $d + ['description' => $branch->description]);
            $this->saveManagerAndAddress($r, $c->business_id, $id, $d);
        });

        return redirect()->route('admin.branches.branch-list')->with('success', 'Branch updated.');
    }

    public function destroy(Request $r, int $id)
    {
        $c = $this->access->owner($r->user());
        $this->branch($c->business_id, $id);
        DB::table('branches')->where(['business_id' => $c->business_id, 'id' => $id])->update(['deleted_at' => now()]);

        return redirect()->route('admin.branches.branch-list')->with('success', 'Branch archived successfully.');
    }

    public function address(Request $r, int $id)
    {
        $c = $this->access->authorize($r->user(), 'branches.view');
        $this->branch($c->business_id, $id);

        // The address is part of the branch form now.
        return redirect()->route($c->is_owner ? 'admin.branches.edit-branch' : 'admin.branches.branch-details', $id);
    }

    public function workingHours(Request $r, int $id)
    {
        $c = $this->access->authorize($r->user(), 'branches.view');
        $this->branch($c->business_id, $id);
        $hours = DB::table('branch_working_hours')->where('branch_id', $id)->get();

        return view('admin.branches.branch-working-hours', compact('hours', 'id'));
    }

    public function assignManager(Request $r, int $id)
    {
        $c = $this->access->owner($r->user());
        $branch = $this->branch($c->business_id, $id);
        $employees = DB::table('business_user')
            ->join('users', 'users.id', '=', 'business_user.user_id')
            ->where('business_user.business_id', $c->business_id)
            ->where('business_user.employment_status', 'active')
            ->get(['users.id', 'users.name', 'users.email']);

        return view('admin.branches.assign-branch-manager', compact('branch', 'employees'));
    }

    public function processAssignManager(Request $r, int $id)
    {
        $c = $this->access->owner($r->user());
        $this->branch($c->business_id, $id);
        $d = $r->validate(['manager_user_id' => ['required', 'integer']]);
        abort_unless(DB::table('business_user')->where(['business_id' => $c->business_id, 'user_id' => $d['manager_user_id']])->where('employment_status', 'active')->exists(), 422);
        $this->setManager($r, $c->business_id, $id, (int) $d['manager_user_id']);

        return back()->with('success', 'Branch manager assigned.');
    }

    public function team(Request $r, int $id)
    {
        $c = $this->access->authorize($r->user(), 'branches.view');
        $branch = $this->branch($c->business_id, $id);
        $team = DB::table('branch_user')->join('users', 'users.id', '=', 'branch_user.user_id')->join('business_user', 'business_user.id', '=', 'branch_user.business_user_id')->leftJoin('roles', 'roles.id', '=', 'business_user.role_id')->where('branch_user.branch_id', $id)->get(['users.id', 'users.name', 'users.email', 'users.mobile', 'roles.name as role']);

        return view('admin.branches.branch-team', compact('branch', 'team'));
    }

    public function performance(Request $r, int $id)
    {
        $c = $this->access->authorize($r->user(), 'analytics.view');
        $branch = $this->branch($c->business_id, $id);
        $base = DB::table('leads')->where('leads.business_id', $c->business_id)->where('leads.branch_id', $id)->whereNull('leads.deleted_at');
        $leadCount = (clone $base)->count();
        $won = (clone $base)->join('lead_statuses', 'lead_statuses.id', '=', 'leads.status_id')->where('lead_statuses.category', 'won')->count();
        $conversionRate = $leadCount ? round($won / $leadCount * 100, 1) : 0;
        $pendingFollowups = DB::table('lead_followups')->where('business_id', $c->business_id)->where('branch_id', $id)->whereIn('status', ['pending', 'open'])->count();

        return view('admin.branches.branch-performance', compact('branch', 'leadCount', 'conversionRate', 'pendingFollowups'));
    }

    public function showSwitcher(Request $r)
    {
        $c = $this->access->context($r->user());
        $branches = DB::table('branches')->where('business_id', $c->business_id)->whereNull('deleted_at')->get();

        return view('admin.branches.branch-switcher', compact('branches'));
    }

    public function switchBranch(Request $r, int $id)
    {
        $c = $this->access->context($r->user());
        $branch = $this->branch($c->business_id, $id);
        if (! $c->is_owner) {
            abort_unless(DB::table('branch_user')->where(['branch_id' => $id, 'user_id' => $r->user()->id])->exists(), 403);
        }session(['active_branch_id' => $branch->id, 'active_branch_name' => $branch->name]);

        return redirect()->route('admin.dashboard.owner-dashboard');
    }

    private function validated(Request $r, int $businessId): array
    {
        return $r->validate(['name' => ['required', 'string', 'max:190'], 'email' => ['nullable', 'email', 'max:190'], 'phone' => ['nullable', 'digits:10'], 'description' => ['sometimes', 'nullable', 'string', 'max:2000'],
            'manager_user_id' => ['nullable', 'integer', Rule::exists('business_user', 'user_id')->where('business_id', $businessId)->where('employment_status', 'active')],
            'line1' => ['nullable', 'required_with:line2,city_name,state_name,postal_code', 'string', 'max:255'], 'line2' => ['nullable', 'string', 'max:255'],
            'city_name' => ['nullable', 'string', 'max:150'], 'state_name' => ['nullable', 'string', 'max:150'], 'postal_code' => ['nullable', 'digits:6']],
            // One friendly message for every rule, so no default technical message is ever shown on the branch form.
            ['name.required' => 'Please enter the branch name.', 'name.string' => 'Please enter the branch name.', 'name.max' => 'The branch name is too long. Keep it under 190 letters.',
                'email.email' => 'Enter a valid email address, like name@example.com.', 'email.max' => 'The email address is too long.',
                'phone.digits' => 'Enter a 10-digit phone number.', 'description.max' => 'The description is too long. Keep it under 2,000 letters.',
                'manager_user_id.integer' => 'Choose an active employee of this business as manager.', 'manager_user_id.exists' => 'Choose an active employee of this business as manager.',
                'line1.required_with' => 'Please add address line 1.', 'line1.max' => 'Address line 1 is too long. Keep it under 255 letters.', 'line2.max' => 'Address line 2 is too long. Keep it under 255 letters.',
                'city_name.max' => 'The city name is too long.', 'state_name.max' => 'The state name is too long.', 'postal_code.digits' => 'The PIN code has 6 digits.',
                '*.string' => 'Please type plain text here.']);
    }

    private function saveManagerAndAddress(Request $r, int $businessId, int $id, array $d): void
    {
        if ($r->has('manager_user_id')) {
            $this->setManager($r, $businessId, $id, filled($d['manager_user_id'] ?? null) ? (int) $d['manager_user_id'] : null);
        }
        if (! $r->has('line1')) {
            return;
        }
        $current = DB::table('branch_addresses')->where('branch_id', $id)->orderByDesc('is_primary')->value('id');
        if (blank($d['line1'] ?? null)) {
            DB::table('branch_addresses')->where('id', $current)->delete();

            return;
        }
        $values = collect(['line1', 'line2', 'city_name', 'state_name', 'postal_code'])->mapWithKeys(fn ($key) => [$key => $d[$key] ?? null])->all() + ['updated_at' => now()];
        $current ? DB::table('branch_addresses')->where('id', $current)->update($values)
            : DB::table('branch_addresses')->insert($values + ['branch_id' => $id, 'is_primary' => true, 'country_id' => DB::table('countries')->where('iso2', 'IN')->value('id'), 'created_at' => now()]);
    }

    private function setManager(Request $r, int $businessId, int $id, ?int $userId): void
    {
        DB::table('branches')->where('business_id', $businessId)->where('id', $id)->update(['manager_user_id' => $userId, 'updated_at' => now()]);
        $owner = (int) DB::table('businesses')->where('id', $businessId)->value('owner_user_id');
        if ($userId && $userId !== $owner) {
            // A manager belongs to the branch team. The owner already sees every branch.
            DB::table('branch_user')->insertOrIgnore(['branch_id' => $id, 'user_id' => $userId, 'business_user_id' => DB::table('business_user')->where('business_id', $businessId)->where('user_id', $userId)->value('id'),
                'is_primary' => ! DB::table('branch_user')->where('user_id', $userId)->exists(), 'assigned_at' => now(), 'created_by' => $r->user()->id, 'created_at' => now(), 'updated_at' => now()]);
        }
    }

    private function employeeOptions(int $businessId)
    {
        return DB::table('business_user')->join('users', 'users.id', '=', 'business_user.user_id')->leftJoin('roles', 'roles.id', '=', 'business_user.role_id')
            ->where('business_user.business_id', $businessId)->where('business_user.employment_status', 'active')->where('users.status', 'active')->orderBy('users.name')->get(['users.id', 'users.name', 'roles.name as role']);
    }

    private function branch(int $businessId, int $id): object
    {
        $row = DB::table('branches')->where(['business_id' => $businessId, 'id' => $id])->whereNull('deleted_at')->first();
        abort_unless($row, 404);

        return $row;
    }
}
