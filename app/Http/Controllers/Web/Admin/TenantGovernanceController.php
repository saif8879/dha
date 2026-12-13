<?php

namespace App\Http\Controllers\Web\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class TenantGovernanceController extends Controller
{
    /** Invitations a person can still accept. An expired one is not pending. */
    private function openInvitations(): \Illuminate\Database\Query\Builder
    {
        return DB::table('employee_invitations')->whereIn('status', ['pending', 'failed'])->whereNull('accepted_at')
            ->where(fn ($query) => $query->whereNull('expires_at')->orWhere('expires_at', '>=', now()));
    }

    public function index()
    {
        $metrics = [
            'businesses' => DB::table('businesses')->whereNull('deleted_at')->count(),
            'active_businesses' => DB::table('businesses')->whereNull('deleted_at')->where('status', 'active')->count(),
            'branches' => DB::table('branches')->whereNull('deleted_at')->count(),
            'active_branches' => DB::table('branches')->whereNull('deleted_at')->where('status', 'active')->count(),
            'memberships' => DB::table('business_user')->count(),
            'active_memberships' => DB::table('business_user')->where('employment_status', 'active')->count(),
            'pending_invitations' => $this->openInvitations()->count(),
            'total_invitations' => DB::table('employee_invitations')->count(),
            'custom_roles' => DB::table('roles')->where('is_system', false)->count(),
            'system_roles' => DB::table('roles')->where('is_system', true)->count(),
        ];

        $roles = DB::table('roles')
            ->select('scope_type', 'is_system', DB::raw('count(*) total'))
            ->groupBy('scope_type', 'is_system')
            ->get();

        $invitations = DB::table('employee_invitations')
            ->join('businesses', 'businesses.id', '=', 'employee_invitations.business_id')
            ->leftJoin('roles', 'roles.id', '=', 'employee_invitations.role_id')
            ->latest('employee_invitations.id')
            ->limit(50)
            ->get([
                'employee_invitations.id',
                'employee_invitations.public_id',
                'employee_invitations.name',
                'employee_invitations.email',
                'employee_invitations.status',
                'employee_invitations.expires_at',
                'employee_invitations.accepted_at',
                'businesses.name as business',
                'businesses.public_id as business_public_id',
                'roles.name as role',
            ]);

        return view('admin-panel.tenant-governance.index', compact('metrics', 'roles', 'invitations'));
    }

    public function memberships(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $status = trim((string) $request->query('status', ''));
        $businessId = trim((string) $request->query('business_id', ''));

        $query = DB::table('business_user')
            ->join('users', 'users.id', '=', 'business_user.user_id')
            ->join('businesses', 'businesses.id', '=', 'business_user.business_id')
            ->leftJoin('roles', 'roles.id', '=', 'business_user.role_id')
            ->whereNull('businesses.deleted_at')
            ->whereNull('users.deleted_at');

        if ($q !== '') {
            $query->where(function ($sq) use ($q) {
                $sq->where('users.name', 'like', "%{$q}%")
                    ->orWhere('users.email', 'like', "%{$q}%")
                    ->orWhere('users.mobile', 'like', "%{$q}%")
                    ->orWhere('users.public_id', 'like', "%{$q}%")
                    ->orWhere('businesses.name', 'like', "%{$q}%")
                    ->orWhere('businesses.public_id', 'like', "%{$q}%")
                    ->orWhere('roles.name', 'like', "%{$q}%");
            });
        }

        if ($status !== '' && $status !== 'all') {
            $query->where('business_user.employment_status', $status);
        }

        if ($businessId !== '') {
            $query->where(function ($bq) use ($businessId) {
                $bq->where('businesses.public_id', $businessId)
                    ->orWhere('businesses.id', $businessId);
            });
        }

        $memberships = $query->select([
            'business_user.id',
            'business_user.business_id',
            'business_user.user_id',
            'business_user.role_id',
            'business_user.employment_status',
            'business_user.is_primary',
            'business_user.joined_at',
            'business_user.created_at',
            'users.public_id as user_public_id',
            'users.name as user_name',
            'users.email as user_email',
            'users.mobile as user_mobile',
            'users.status as user_status',
            'users.platform_role',
            'businesses.public_id as business_public_id',
            'businesses.name as business_name',
            'roles.name as role_name',
        ])
        ->latest('business_user.created_at')
        ->paginate(20)
        ->withQueryString();

        // Attach assigned branches for each membership
        $memberships->getCollection()->transform(function ($m) {
            $m->branch_names = DB::table('branch_user')
                ->join('branches', 'branches.id', '=', 'branch_user.branch_id')
                ->where('branch_user.user_id', $m->user_id)
                ->where('branches.business_id', $m->business_id)
                ->whereNull('branches.deleted_at')
                ->pluck('branches.name')
                ->toArray();
            return $m;
        });

        $counts = [
            'total' => DB::table('business_user')->count(),
            'active' => DB::table('business_user')->where('employment_status', 'active')->count(),
            'inactive' => DB::table('business_user')->where('employment_status', '!=', 'active')->count(),
        ];

        return view('admin-panel.tenant-governance.memberships', compact('memberships', 'q', 'status', 'businessId', 'counts'));
    }

    public function membershipShow($id)
    {
        $membership = DB::table('business_user')
            ->join('users', 'users.id', '=', 'business_user.user_id')
            ->join('businesses', 'businesses.id', '=', 'business_user.business_id')
            ->leftJoin('roles', 'roles.id', '=', 'business_user.role_id')
            ->leftJoin('users as creator', 'creator.id', '=', 'business_user.created_by')
            ->where('business_user.id', $id)
            ->select([
                'business_user.*',
                'users.public_id as user_public_id',
                'users.name as user_name',
                'users.email as user_email',
                'users.mobile as user_mobile',
                'users.status as user_status',
                'users.platform_role',
                'users.created_at as user_registered_at',
                'businesses.public_id as business_public_id',
                'businesses.name as business_name',
                'businesses.status as business_status',
                'businesses.created_at as business_created_at',
                'roles.name as role_name',
                'roles.scope_type as role_scope',
                'roles.is_system as role_is_system',
                'creator.name as creator_name',
            ])
            ->first();

        abort_unless($membership, 404);

        $branches = DB::table('branch_user')
            ->join('branches', 'branches.id', '=', 'branch_user.branch_id')
            ->where('branch_user.user_id', $membership->user_id)
            ->where('branches.business_id', $membership->business_id)
            ->whereNull('branches.deleted_at')
            ->select(['branches.*', 'branch_user.created_at as assigned_at'])
            ->get();

        return view('admin-panel.tenant-governance.membership-show', compact('membership', 'branches'));
    }

    public function invitations(Request $request)
    {
        $q = trim((string) $request->query('q', ''));
        $status = trim((string) $request->query('status', ''));
        $businessId = trim((string) $request->query('business_id', ''));

        $query = DB::table('employee_invitations')
            ->join('businesses', 'businesses.id', '=', 'employee_invitations.business_id')
            ->leftJoin('roles', 'roles.id', '=', 'employee_invitations.role_id')
            ->leftJoin('users as inviter', 'inviter.id', '=', 'employee_invitations.invited_by')
            ->whereNull('businesses.deleted_at');

        if ($q !== '') {
            $query->where(function ($sq) use ($q) {
                $sq->where('employee_invitations.name', 'like', "%{$q}%")
                    ->orWhere('employee_invitations.email', 'like', "%{$q}%")
                    ->orWhere('employee_invitations.mobile', 'like', "%{$q}%")
                    ->orWhere('employee_invitations.public_id', 'like', "%{$q}%")
                    ->orWhere('businesses.name', 'like', "%{$q}%")
                    ->orWhere('roles.name', 'like', "%{$q}%");
            });
        }

        if ($status !== '' && $status !== 'all') {
            if ($status === 'expired') {
                $query->whereNull('employee_invitations.accepted_at')
                    ->whereNotNull('employee_invitations.expires_at')
                    ->where('employee_invitations.expires_at', '<', now());
            } elseif ($status === 'accepted') {
                $query->whereNotNull('employee_invitations.accepted_at');
            } elseif ($status === 'pending') {
                $query->whereNull('employee_invitations.accepted_at')
                    ->where('employee_invitations.status', 'pending')
                    ->where(function ($eq) {
                        $eq->whereNull('employee_invitations.expires_at')
                            ->orWhere('employee_invitations.expires_at', '>=', now());
                    });
            } else {
                $query->where('employee_invitations.status', $status);
            }
        }

        if ($businessId !== '') {
            $query->where(function ($bq) use ($businessId) {
                $bq->where('businesses.public_id', $businessId)
                    ->orWhere('businesses.id', $businessId);
            });
        }

        $invitations = $query->select([
            'employee_invitations.*',
            'businesses.public_id as business_public_id',
            'businesses.name as business_name',
            'roles.name as role_name',
            'inviter.name as inviter_name',
            'inviter.email as inviter_email',
        ])
        ->latest('employee_invitations.created_at')
        ->paginate(20)
        ->withQueryString();

        // Attach assigned branches for each invitation
        $invitations->getCollection()->transform(function ($inv) {
            if (Schema::hasTable('employee_invitation_branch')) {
                $inv->branch_names = DB::table('employee_invitation_branch')
                    ->join('branches', 'branches.id', '=', 'employee_invitation_branch.branch_id')
                    ->where('employee_invitation_branch.employee_invitation_id', $inv->id)
                    ->whereNull('branches.deleted_at')
                    ->pluck('branches.name')
                    ->toArray();
            } else {
                $inv->branch_names = [];
            }
            return $inv;
        });

        $counts = [
            'total' => DB::table('employee_invitations')->count(),
            'pending' => $this->openInvitations()->count(),
            'accepted' => DB::table('employee_invitations')->whereNotNull('accepted_at')->count(),
            'expired' => DB::table('employee_invitations')->whereNull('accepted_at')->whereNotNull('expires_at')->where('expires_at', '<', now())->count(),
        ];

        return view('admin-panel.tenant-governance.invitations', compact('invitations', 'q', 'status', 'businessId', 'counts'));
    }

    public function invitationShow($id)
    {
        $invitation = DB::table('employee_invitations')
            ->join('businesses', 'businesses.id', '=', 'employee_invitations.business_id')
            ->leftJoin('roles', 'roles.id', '=', 'employee_invitations.role_id')
            ->leftJoin('users as inviter', 'inviter.id', '=', 'employee_invitations.invited_by')
            ->where(is_numeric($id) ? 'employee_invitations.id' : 'employee_invitations.public_id', $id)
            ->select([
                'employee_invitations.*',
                'businesses.public_id as business_public_id',
                'businesses.name as business_name',
                'businesses.status as business_status',
                'roles.name as role_name',
                'roles.scope_type as role_scope',
                'inviter.name as inviter_name',
                'inviter.email as inviter_email',
            ])
            ->first();

        abort_unless($invitation, 404);

        $branches = [];
        if (Schema::hasTable('employee_invitation_branch')) {
            $branches = DB::table('employee_invitation_branch')
                ->join('branches', 'branches.id', '=', 'employee_invitation_branch.branch_id')
                ->where('employee_invitation_branch.employee_invitation_id', $invitation->id)
                ->whereNull('branches.deleted_at')
                ->select(['branches.id', 'branches.public_id', 'branches.name', 'branches.status', 'branches.city'])
                ->get();
        }

        return view('admin-panel.tenant-governance.invitation-show', compact('invitation', 'branches'));
    }
}
