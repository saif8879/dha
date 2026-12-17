<?php

namespace App\Http\Middleware;

use App\Services\Auth\RbacService;
use App\Services\Crm\LeadVisibility;
use App\Support\ApiResponse;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    public function __construct(private readonly RbacService $rbac) {}

    public function handle(Request $request, Closure $next): Response
    {
        $publicId = (string) $request->route('business');
        $business = DB::table('businesses')
            ->where('public_id', $publicId)
            ->whereNull('deleted_at')
            ->first();
        if (! $business) {
            return ApiResponse::error('Business not found', 'RESOURCE_NOT_FOUND', 404);
        }

        $user = $request->user();
        $isSuperAdmin = $user?->platform_role === 'super_admin';
        // SECURITY (second pass): "Suspended" set by the platform team now really blocks the business.
        // Before this the status was saved but never checked, so a suspended business kept working.
        if (! $isSuperAdmin && ($business->status ?? null) === 'suspended') {
            return ApiResponse::error('This business is suspended. Please contact Dhanode support.', 'BUSINESS_SUSPENDED', 403);
        }
        $membership = $user
            ? DB::table('business_user')
                ->join('roles', 'roles.id', '=', 'business_user.role_id')
                ->where('business_user.business_id', $business->id)
                ->where('business_user.user_id', $user->id)
                ->where('business_user.employment_status', 'active')
                ->first([
                    'business_user.id as business_user_id',
                    'business_user.role_id',
                    'roles.code as role_code',
                    'roles.is_system',
                ])
            : null;

        if (! $isSuperAdmin && ! $membership) {
            return ApiResponse::error('Business access denied', 'TENANT_ACCESS_DENIED', 403);
        }

        $isBusinessAdmin = $isSuperAdmin || ($membership && (int) $business->owner_user_id === (int) $user->id) || (
            $membership
            && $membership->is_system
            && in_array($membership->role_code, ['business_owner', 'business_admin', 'owner', 'admin'], true)
        );
        $permissions = $isBusinessAdmin || ! $membership
            ? ['*']
            : $this->rbac->effectivePermissions(
                $user->id,
                $business->id,
                $membership->role_id
            );

        if (! $isBusinessAdmin && ($required = $this->requiredPermission($request))) {
            $allowed = $this->rbac->allows($permissions, $required);
            if (! $allowed) {
                return ApiResponse::error(
                    'Your assigned role does not allow this action.',
                    'ROLE_PERMISSION_DENIED',
                    403,
                    ['required_permission' => $required]
                );
            }
        }
        if (! $isBusinessAdmin
            && $request->isMethod('PUT')
            && str_ends_with($this->routeUri($request), '/ai/auto-reply')
            && ! $this->rbac->allows($permissions, 'whatsapp.update')) {
            return ApiResponse::error(
                'Your assigned role does not allow this action.',
                'ROLE_PERMISSION_DENIED',
                403,
                ['required_permission' => 'whatsapp.update']
            );
        }

        $request->attributes->set('business', $business);
        $request->attributes->set('business_membership', $membership);
        $request->attributes->set('business_permissions', $permissions);

        $branchHeader = trim((string) $request->header('X-Branch-Id'));
        if ($branchHeader !== '') {
            $branch = DB::table('branches')
                ->where('business_id', $business->id)
                ->where('public_id', $branchHeader)
                ->whereNull('deleted_at')
                ->first();
            if (! $branch) {
                return ApiResponse::error('Branch access denied', 'BRANCH_ACCESS_DENIED', 403);
            }
            if (! $isBusinessAdmin && ! DB::table('branch_user')
                ->where('business_user_id', $membership->business_user_id)
                ->where('branch_id', $branch->id)
                ->exists()) {
                return ApiResponse::error(
                    'This branch is not assigned to your account.',
                    'BRANCH_ACCESS_DENIED',
                    403
                );
            }
            $request->attributes->set('branch', $branch);
        }

        if ($request->route('lead')) {
            app(LeadVisibility::class)->assertVisible($request, $business->id, (string) $request->route('lead'));
        }

        return $next($request);
    }

    /**
     * SECURITY FIX: map EVERY business sub-resource to its RBAC module. Before this fix only
     * leads/customers/whatsapp/employees/roles/analytics/billing were checked, so any member
     * (for example a sales employee with view-only rights) could change business settings,
     * branches, AI training, image/video generation (spending credits), Meta ads, catalog, etc.
     */
    private const MODULES = [
        'employees' => 'employees',
        'roles' => 'roles',
        'leads' => 'leads', 'lead-imports' => 'leads', 'assignment-rules' => 'leads', 'followups' => 'leads',
        'lead-dashboard' => 'leads', 'meta-leads' => 'leads',
        'customers' => 'customers', 'feedback-requests' => 'customers', 'feedback' => 'customers',
        'reengagement-campaigns' => 'customers', 'reengagement' => 'customers', 'reengagement-analytics' => 'customers',
        'greeting-automations' => 'customers', 'customer-segments' => 'customers',
        'whatsapp' => 'whatsapp', 'whatsapp-accounts' => 'whatsapp', 'whatsapp-templates' => 'whatsapp',
        'whatsapp-automation-rules' => 'whatsapp', 'conversations' => 'whatsapp',
        'conversations-unread-count' => 'whatsapp', 'msgking' => 'whatsapp',
        'dashboard' => 'analytics', 'analytics' => 'analytics', 'reports' => 'analytics',
        'subscription' => 'billing', 'orders' => 'billing', 'credit-orders' => 'billing', 'payment-methods' => 'billing',
        'invoices' => 'billing', 'instamojo' => 'billing', 'plan-usage' => 'billing', 'credit-transactions' => 'billing',
        'credits' => 'credits_wallet',
        'branches' => 'branches',
        'logo' => 'business', 'address' => 'business', 'social-links' => 'business', 'working-hours' => 'business',
        'profile-completion' => 'business', 'website-scan' => 'business',
        'settings' => 'settings', 'connected-apps' => 'settings',
        'ai' => 'ai_training', 'training-sessions' => 'ai_training', 'knowledge-sources' => 'ai_training',
        'training-progress' => 'ai_training', 'product-trainings' => 'ai_training',
        'business-qa' => 'business_qa',
        'images' => 'images', 'image-generation' => 'images', 'image-jobs' => 'images', 'generated-images' => 'images',
        'creative-collections' => 'images',
        'videos' => 'videos', 'video-generation' => 'videos', 'video-prompts' => 'videos', 'generated-videos' => 'videos',
        'motion-studio' => 'videos',
        'content' => 'content', 'content-projects' => 'content', 'content-prompts' => 'content', 'generations' => 'content',
        'generated-assets' => 'content', 'scheduled-generations' => 'content', 'brand-kits' => 'content', 'youtube' => 'content',
        'ad-campaigns' => 'meta', 'ad-accounts' => 'meta', 'social-accounts' => 'meta',
        'catalog' => 'catalog',
        'brand-ambassadors' => 'brand_ambassadors',
        'voice-calling' => 'voice',
        'linkedin' => 'linkedin',
    ];

    /**
     * Modules that were not checked at all before this fix. Reading stays open to every member (the
     * mobile app shows some of this data on shared screens and lists like branches are needed by
     * everyone); every change - create, update, delete, generate (spends credits) - needs the permission.
     * Leads, customers, WhatsApp, employees, roles, analytics and billing keep their read checks.
     */
    private const WRITE_ONLY_MODULES = [
        'business', 'settings', 'credits_wallet', 'branches', 'ai_training', 'business_qa', 'images',
        'videos', 'content', 'meta', 'catalog', 'brand_ambassadors', 'voice',
    ];

    /** The matched route's own pattern, e.g. "api/v1/businesses/{business}/employees/{user}". */
    private function routeUri(Request $request): string
    {
        return (string) ($request->route()?->uri() ?? '');
    }

    private function requiredPermission(Request $request): ?string
    {
        $isRead = in_array($request->method(), ['GET', 'HEAD'], true);
        // SECURITY FIX (second pass): decide from the matched ROUTE, never from the raw URL text.
        // The raw URL can be percent-encoded ("/%65mployees" still opens the employees route),
        // which made every permission check below skippable.
        $uri = $this->routeUri($request);
        if (! $isRead && preg_match('#/followups(?:/\{[^/}]+\})?$#', $uri)) {
            return 'leads.followups';
        }
        $segments = explode('/', trim($uri, '/'));
        $businessPosition = array_search('businesses', $segments, true);
        if ($businessPosition === false) {
            return null;
        }
        $resource = $segments[$businessPosition + 2] ?? null;
        // POST on an existing record (route has a record id after the resource) is an update/action.
        $hasRecordParam = collect($request->route()?->parameters() ?? [])->except(['business'])->isNotEmpty();
        $action = match ($request->method()) {
            'GET', 'HEAD' => 'view',
            'POST' => $hasRecordParam ? 'update' : 'create',
            'DELETE' => 'delete',
            default => 'update',
        };
        if (! $resource) {
            // PUT/PATCH/DELETE /businesses/{business} changes the business itself.
            return $isRead ? null : 'business.'.$action;
        }
        if ($resource === 'ai' && ($segments[$businessPosition + 3] ?? null) === 'auto-reply') {
            return 'ai_training.'.($isRead ? 'view' : 'update');
        }
        if ($resource === 'social') {
            // Instagram and Threads: reading needs social.view; every change is checked per action by the Social controllers
            // (publishing, inbox replies and account management need different permissions).
            return $isRead ? 'social.view' : null;
        }
        $module = self::MODULES[$resource] ?? null;
        if (! $module) {
            // Unknown sub-resource: reads stay open, changes need full business admin rights.
            return $isRead ? null : 'business.manage';
        }
        if ($module === 'billing') {
            return 'billing.manage';
        }
        if (in_array($module, self::WRITE_ONLY_MODULES, true)) {
            if ($isRead) {
                return null;
            }
            $module = $module === 'credits_wallet' ? 'billing' : $module;
        }

        return $module.'.'.$action;
    }
}
