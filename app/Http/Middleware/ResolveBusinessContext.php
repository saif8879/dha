<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class ResolveBusinessContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return $next($request);
        }

        $businesses = DB::table('businesses')
            ->leftJoin('business_user', function ($join) use ($user): void {
                $join->on('business_user.business_id', '=', 'businesses.id')
                    ->where('business_user.user_id', '=', $user->id);
            })
            ->whereNull('businesses.deleted_at')
            ->where(function ($query) use ($user): void {
                $query->where('businesses.owner_user_id', $user->id)
                    ->orWhereNotNull('business_user.user_id');
            })
            ->orderByDesc('business_user.is_primary')
            ->orderBy('businesses.name')
            ->get(['businesses.id', 'businesses.public_id', 'businesses.name']);

        $activeBusiness = $businesses->firstWhere('id', (int) session('active_business_id'))
            ?? $businesses->first();
        $branches = collect();
        $activeBranch = null;

        if ($activeBusiness) {
            $branches = DB::table('branches')->where('business_id', $activeBusiness->id)
                ->whereNull('deleted_at')->orderBy('name')
                ->get(['id', 'public_id', 'name']);
            $activeBranch = $branches->firstWhere('id', (int) session('active_branch_id'));
            session([
                'active_business_id' => $activeBusiness->id,
                'active_business_name' => $activeBusiness->name,
                'active_branch_id' => $activeBranch?->id,
                'active_branch_name' => $activeBranch?->name,
            ]);
        } else {
            session()->forget(['active_business_id', 'active_business_name', 'active_branch_id', 'active_branch_name']);
        }

        View::share('webBusinesses', $businesses);
        View::share('webBranches', $branches);
        View::share('webActiveBusiness', $activeBusiness);
        View::share('webActiveBranch', $activeBranch);
        $unread = DB::table('notifications')->where('notifiable_type', $user->getMorphClass())->where('notifiable_id', (string) $user->getKey())->whereNull('read_at')->count();
        View::share('webUnreadNotificationCount', $unread);

        return $next($request);
    }
}
