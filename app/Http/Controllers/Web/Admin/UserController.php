<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use App\Services\Platform\PlatformAuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserController extends Controller
{
    public function __construct(private readonly PlatformAuditLogger $audit) {}

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $status = $request->query('status');
        $users = DB::table('users')->whereNull('deleted_at')->when($q, fn ($x) => $x->where(fn ($y) => $y->where('name', 'like', "%{$q}%")->orWhere('email', 'like', "%{$q}%")->orWhere('mobile', 'like', "%{$q}%")))->when($status, fn ($x) => $x->where('status', $status))->select('users.*')->selectSub(DB::table('business_user')->selectRaw('count(*)')->whereColumn('business_user.user_id', 'users.id')->where('employment_status', 'active'), 'business_count')->latest('created_at')->paginate(25)->withQueryString();

        return view('admin-panel.users.index', compact('users', 'q', 'status'));
    }

    public function status(Request $request, string $user)
    {
        $d = $request->validate(['status' => 'required|in:active,suspended,inactive,pending', 'reason' => 'required|string|min:10|max:500', 'confirm_target' => 'required|string']);
        $row = DB::table('users')->where('public_id', $user)->whereNull('deleted_at')->first();
        abort_unless($row, 404);
        abort_if($row->id === $request->user()->id, 422, 'You cannot change your own status.');
        abort_unless(hash_equals((string) $row->email, $d['confirm_target']), 422, 'Confirmation must match the user email.');
        DB::transaction(function () use ($request, $row, $d) {
            DB::table('users')->where('id', $row->id)->update(['status' => $d['status'], 'updated_at' => now()]);
            $this->audit->record($request, 'platform.user.status', 'User', $row->public_id, ['status' => $row->status], ['status' => $d['status']], $d['reason']);
        });

        return back()->with('success', 'User status updated and audited.');
    }

    public function show(string $user)
    {
        $u = DB::table('users')
            ->where(is_numeric($user) ? 'id' : 'public_id', $user)
            ->whereNull('deleted_at')
            ->first();

        abort_unless($u, 404);

        $memberships = DB::table('business_user')
            ->join('businesses', 'businesses.id', '=', 'business_user.business_id')
            ->leftJoin('roles', 'roles.id', '=', 'business_user.role_id')
            ->where('business_user.user_id', $u->id)
            ->select([
                'businesses.id as business_id',
                'businesses.public_id as business_public_id',
                'businesses.name as business_name',
                'roles.name as role_name',
                'business_user.employment_status',
                'business_user.is_primary',
                'business_user.created_at as joined_at',
            ])
            ->get();

        $branches = DB::table('branch_user')
            ->join('branches', 'branches.id', '=', 'branch_user.branch_id')
            ->join('businesses', 'businesses.id', '=', 'branches.business_id')
            ->where('branch_user.user_id', $u->id)
            ->select([
                'branches.id as branch_id',
                'branches.public_id as branch_public_id',
                'branches.name as branch_name',
                'branches.code as branch_code',
                'businesses.name as business_name',
                'branch_user.created_at as assigned_at',
            ])
            ->get();

        return view('admin-panel.users.show', compact('u', 'memberships', 'branches'));
    }
}
