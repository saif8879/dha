<?php

namespace App\Http\Middleware;

use App\Services\Auth\RbacService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    protected $rootView = 'app';

    public function share(Request $request): array
    {
        $user = $request->user();
        $businessId = (int) session('active_business_id');
        if ($user && ! $businessId) {
            $businessId = (int) (DB::table('businesses')
                ->leftJoin('business_user', function ($join) use ($user) {
                    $join->on('business_user.business_id', '=', 'businesses.id')
                        ->where('business_user.user_id', $user->id);
                })
                ->whereNull('businesses.deleted_at')
                ->where(function ($query) use ($user) {
                    $query->where('businesses.owner_user_id', $user->id)
                        ->orWhereNotNull('business_user.user_id');
                })
                ->orderByDesc('business_user.is_primary')
                ->value('businesses.id') ?: 0);
            if ($businessId) {
                session(['active_business_id' => $businessId]);
            }
        }
        $branchId = session('active_branch_id') ? (int) session('active_branch_id') : null;
        $membership = $user && $businessId ? DB::table('business_user')
            ->leftJoin('roles', 'roles.id', '=', 'business_user.role_id')
            ->where('business_user.user_id', $user->id)
            ->where('business_user.business_id', $businessId)
            ->first(['business_user.role_id', 'roles.code as role_code', 'roles.is_system']) : null;
        $owner = $user && $businessId && DB::table('businesses')->where('id', $businessId)->where('owner_user_id', $user->id)->exists();
        $admin = $user?->platform_role === 'super_admin' || $owner || ($membership && $membership->is_system && in_array($membership->role_code, ['business_owner', 'business_admin', 'owner', 'admin'], true));
        $permissions = $admin ? ['*'] : ($membership ? app(RbacService::class)->effectivePermissions($user->id, $businessId, $membership->role_id, $branchId) : []);
        $businesses = $user ? DB::table('businesses')->leftJoin('business_user', function ($join) use ($user) {
            $join->on('business_user.business_id', '=', 'businesses.id')->where('business_user.user_id', $user->id);
        })->whereNull('businesses.deleted_at')->where(function ($query) use ($user) {
            $query->where('businesses.owner_user_id', $user->id)->orWhereNotNull('business_user.user_id');
        })->get(['businesses.id', 'businesses.public_id', 'businesses.name']) : collect();
        $branches = $businessId ? DB::table('branches')->where('business_id', $businessId)->whereNull('deleted_at')->get(['id', 'public_id', 'name']) : collect();
        $balance = $businessId ? max(0, (int) DB::table('credit_wallets')->where('business_id', $businessId)->value('balance')) : 0;

        return [...parent::share($request),
            'name' => config('app.name', 'Dhanode'),
            'features' => ['planEnabled' => true],
            'auth' => ['user' => $user ? [
                'id' => $user->id, 'name' => $user->name, 'email' => $user->email, 'mobile' => $user->mobile,
                'avatar' => $user->avatar_path, 'role' => $user->platform_role, 'is_owner' => $owner,
                'permissions' => $permissions, 'credit_balance' => $balance,
                'two_factor_enabled' => !empty($user->two_factor_confirmed_at),
                'business' => $businesses->firstWhere('id', $businessId),
                'branch' => $branches->firstWhere('id', $branchId),
            ] : null],
            'businessContext' => [
                'businesses' => $businesses, 'branches' => $branches,
                'activeBusinessId' => $businessId ?: null, 'activeBranchId' => $branchId,
            ],
            'flash' => ['success' => fn () => $request->session()->get('success'), 'error' => fn () => $request->session()->get('error')],
            'sidebarOpen' => $request->cookie('sidebar_state', 'true') === 'true',
            'locale' => $request->session()->get('locale', 'en-IN'), 'availableLocales' => ['en-IN', 'hi-Latn-IN'],
        ];
    }
}

