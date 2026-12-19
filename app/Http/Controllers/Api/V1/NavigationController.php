<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\Auth\RbacService;
use App\Support\ApiResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class NavigationController extends Controller
{
    /** The first app version that has the screen an item opens. */
    private const MIN_APP_VERSION = [
        'more_voice' => '1.1.60',
        'more_marketing_overview' => '1.1.65',
    ];

    public function __construct(private readonly RbacService $rbac) {}

    public function index(Request $request): Response
    {
        $membership = $this->membership($request);
        $isPlatformAdmin = in_array($request->user()->platform_role, ['super_admin', 'platform_admin'], true);
        $branchId = null;
        $branchPublicId = trim((string) $request->header('X-Branch-Id'));
        if ($membership && $branchPublicId !== '') {
            $branchId = DB::table('branches')
                ->where('business_id', $membership->business_id)
                ->where('public_id', $branchPublicId)
                ->whereNull('deleted_at')
                ->value('id');
            if (! $branchId) {
                return ApiResponse::error('Branch access denied', 'BRANCH_ACCESS_DENIED', 403);
            }
            $isBusinessAdmin = $membership->is_system
                && in_array($membership->role_code, ['business_owner', 'business_admin', 'owner', 'admin'], true);
            if (! $isPlatformAdmin && ! $isBusinessAdmin && ! DB::table('branch_user')
                ->where('business_user_id', $membership->business_user_id)
                ->where('branch_id', $branchId)
                ->exists()) {
                return ApiResponse::error(
                    'This branch is not assigned to your account.',
                    'BRANCH_ACCESS_DENIED',
                    403
                );
            }
        }
        $permissions = $isPlatformAdmin ? ['*'] : [];
        if ($membership) {
            $isBusinessAdmin = $membership->is_system
                && in_array($membership->role_code, ['business_owner', 'business_admin', 'owner', 'admin'], true);
            $permissions = $isBusinessAdmin
                ? ['*']
                : $this->rbac->effectivePermissions(
                    $request->user()->id,
                    $membership->business_id,
                    $membership->role_id,
                    $branchId
                );
        }

        $employeeScope = $membership
            && ! in_array($membership->role_code, ['business_owner', 'business_admin', 'owner', 'admin', 'branch_manager', 'sales_manager'], true);
        $items = DB::table('mobile_navigation_items')
            ->where('is_active', true)
            ->orderBy('surface')
            ->orderBy('sort_order')
            ->get()
            ->filter(function (object $item) use ($permissions, $request): bool {
                // Older installed apps cannot open a newly introduced screen, so they do not get its item.
                $minimum = self::MIN_APP_VERSION[$item->code] ?? null;
                if ($minimum && version_compare((string) $request->header('X-App-Version', '0'), $minimum, '<')) {
                    return false;
                }
                $required = json_decode((string) $item->permission_codes, true) ?: [];
                if ($required === []) {
                    return true;
                }
                $matches = collect($required)->map(
                    fn (string $permission): bool => $this->rbac->allows($permissions, $permission)
                );

                return $item->match_all_permissions
                    ? ! $matches->contains(false)
                    : $matches->contains(true);
            })
            ->map(fn (object $item): array => [
                'code' => $item->code,
                'surface' => $item->surface,
                'section' => $item->section,
                'title' => $employeeScope && $item->employee_title ? $item->employee_title : $item->title,
                'subtitle' => $employeeScope && $item->employee_subtitle ? $item->employee_subtitle : $item->subtitle,
                'route' => $item->route,
                'icon' => $item->icon,
                'sort_order' => (int) $item->sort_order,
            ])->values();

        return ApiResponse::success([
            'items' => $items,
            'role' => $membership?->role_code ?? $request->user()->platform_role,
            'employee_scope' => (bool) $employeeScope,
            'permissions' => $permissions,
        ], 'Mobile navigation loaded');
    }

    private function membership(Request $request): ?object
    {
        $businessPublicId = trim((string) $request->header('X-Business-Id'));

        return DB::table('business_user')
            ->join('businesses', 'businesses.id', '=', 'business_user.business_id')
            ->join('roles', 'roles.id', '=', 'business_user.role_id')
            ->where('business_user.user_id', $request->user()->id)
            ->where('business_user.employment_status', 'active')
            ->where('businesses.status', 'active')
            ->whereNull('businesses.deleted_at')
            ->when($businessPublicId !== '', fn ($query) => $query->where('businesses.public_id', $businessPublicId))
            ->orderByDesc('business_user.is_primary')
            ->first([
                'business_user.id as business_user_id', 'business_user.business_id', 'business_user.role_id',
                'roles.code as role_code', 'roles.is_system',
            ]);
    }
}
