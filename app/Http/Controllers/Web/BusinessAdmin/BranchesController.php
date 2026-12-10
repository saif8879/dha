<?php

namespace App\Http\Controllers\Web\BusinessAdmin;

use App\Actions\Tenant\CreateBranchAction;
use App\Services\Auth\WebTenantAccessService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BranchesController
{
    public function __construct(private readonly WebTenantAccessService $access, private readonly CreateBranchAction $branches) {}

    public function index(Request $r)
    {
        $c = $this->access->authorize($r->user(), 'branches.view');
        $branches = DB::table('branches')
            ->where('business_id', $c->business_id)
            ->whereNull('deleted_at')
            ->select('branches.*')
            ->selectSub(DB::table('branch_user')->selectRaw('count(*)')->whereColumn('branch_user.branch_id', 'branches.id'), 'employee_count')
            ->paginate(15);

        return view('admin.branches.branch-list', compact('branches'));
    }

    public function create(Request $r)
    {
        $this->access->owner($r->user());

        return view('admin.branches.create-branch');
    }

    public function store(Request $r)
    {
        $c = $this->access->owner($r->user());
        $d = $r->validate(['name' => ['required', 'string', 'max:190'], 'email' => ['nullable', 'email', 'max:190'], 'phone' => ['nullable', 'digits:10'], 'description' => ['nullable', 'string', 'max:2000']]);
        $this->branches->execute($c->business_id, $r->user()->id, $d);

        return redirect()->route('admin.branches.branch-list')->with('success', 'Branch created with a generated code.');
    }

    public function show(Request $r, int $id)
    {
        $c = $this->access->authorize($r->user(), 'branches.view');
        $branch = $this->branch($c->business_id, $id);
        $team = DB::table('branch_user')->join('users', 'users.id', '=', 'branch_user.user_id')->join('business_user', 'business_user.id', '=', 'branch_user.business_user_id')->leftJoin('roles', 'roles.id', '=', 'business_user.role_id')->where('branch_user.branch_id', $id)->get(['users.id', 'users.name', 'users.email', 'users.mobile', 'roles.name as role']);

        return view('admin.branches.branch-details', compact('branch', 'team'));
    }

    public function edit(Request $r, int $id)
    {
        $c = $this->access->owner($r->user());
        $branch = $this->branch($c->business_id, $id);

        return view('admin.branches.edit-branch', compact('branch'));
    }

    public function update(Request $r, int $id)
    {
        $c = $this->access->owner($r->user());
        $d = $r->validate(['name' => ['required', 'string', 'max:190'], 'email' => ['nullable', 'email', 'max:190'], 'phone' => ['nullable', 'digits:10'], 'description' => ['nullable', 'string', 'max:2000']]);
        $this->branches->update($c->business_id, $id, $d);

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
        $address = DB::table('branch_addresses')->where('branch_id', $id)->first();

        return view('admin.branches.branch-address', compact('address', 'id'));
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
        DB::table('branches')->where('id', $id)->update(['manager_user_id' => $d['manager_user_id'], 'updated_at' => now()]);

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
        $base = DB::table('leads')->where('business_id', $c->business_id)->where('branch_id', $id)->whereNull('deleted_at');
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

    private function branch(int $businessId, int $id): object
    {
        $row = DB::table('branches')->where(['business_id' => $businessId, 'id' => $id])->whereNull('deleted_at')->first();
        abort_unless($row, 404);

        return $row;
    }
}
