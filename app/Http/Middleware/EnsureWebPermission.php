<?php

namespace App\Http\Middleware;

use App\Services\Auth\WebTenantAccessService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

class EnsureWebPermission
{
    /**
     * SECURITY FIX: before this, the business web panel checked a permission only on the few routes
     * that passed one explicitly (voice calling, video). Every other page and form (leads, customers,
     * WhatsApp, AI training, images, Meta ads, billing ...) was open to any active member of the
     * business. Now the module is worked out from the URL when no permission is given.
     * Team access, branches, business setup and dashboards keep their own checks inside the controllers.
     */
    private const MODULES = [
        'leads' => 'leads',
        'customers' => 'customers',
        'feedback-re-engagement' => 'customers',
        'whatsapp' => 'whatsapp',
        'ai-training' => 'ai_training',
        'ai-content' => 'content',
        'meta-ads' => 'meta',
        'billing-credits' => 'billing',
        'integrations-system' => 'settings',
        'business-reports' => 'analytics',
        // 'dashboard' is not listed: DashboardController already decides who sees which dashboard,
        // and it is the landing page after login.
    ];

    /** Second-level overrides: [first segment][second segment] => module, or null for "no check". */
    private const SUB_MODULES = [
        'ai-content' => [
            'image-generation' => 'images', 'image-library' => 'images',
            'video-generation' => 'videos', 'motion-studio' => 'videos',
            'catalog' => 'catalog', 'product-catalog' => 'catalog',
            'brand-ambassadors' => 'brand_ambassadors',
        ],
        'ai-training' => ['business-qa' => 'business_qa'],
        // Personal / account pages every member needs.
        'integrations-system' => [
            'notifications' => null, 'notification-preferences' => null, 'support-tickets' => null,
            'create-support-ticket' => null, 'ticket-conversation' => null, 'support-attachments' => null,
            'product-training' => null, 'account-deletion-request' => null, 'privacy-data-controls' => null,
            // A person's own data export (the page lists and sends only the signed-in user's exports).
            'data-exports' => null,
        ],
    ];

    public function __construct(private readonly WebTenantAccessService $access) {}

    public function handle(Request $request, Closure $next, ?string $permission = null): Response
    {
        if ($this->superAdminWithoutBusiness($request)) {
            // Nothing to show in the business panel: open the platform control center instead of the
            // "Active business membership required." page. Forms and data calls still get the 403.
            return redirect()->route('platform-admin.dashboard');
        }
        $context = $this->access->context($request->user());
        View::share('webPermissionCodes', $context->permissions);
        View::share('webIsBusinessOwner', $context->is_owner);
        $permission ??= $this->permissionFromPath($request);
        if ($permission) {
            $this->access->authorize($request->user(), $permission, $context->business_id, $context->branch_id);
        }

        return $next($request);
    }

    /** A super admin opening a business page with no active membership in the active business (the same test WebTenantAccessService makes). */
    private function superAdminWithoutBusiness(Request $request): bool
    {
        $user = $request->user();
        if ($user?->platform_role !== 'super_admin' || $user->status !== 'active'
            || ! in_array($request->method(), ['GET', 'HEAD'], true) || $request->expectsJson()) {
            return false;
        }
        $businessId = (int) session('active_business_id');

        return ! $businessId || ! DB::table('business_user')->where('user_id', $user->id)
            ->where('business_id', $businessId)->where('employment_status', 'active')->exists();
    }

    private function permissionFromPath(Request $request): ?string
    {
        // Business panel URLs look like /admin/{module}/{page}/...
        // Read the matched route's own pattern (not the raw URL), so encoded or odd URLs cannot change the result.
        $uri = (string) ($request->route()?->uri() ?? '');
        $segments = explode('/', trim($uri, '/'));
        if (($segments[0] ?? '') !== 'admin') {
            return null;
        }
        $first = (string) ($segments[1] ?? '');
        $second = (string) ($segments[2] ?? '');
        if (! array_key_exists($first, self::MODULES)) {
            return null;
        }
        $module = self::MODULES[$first];
        if (isset(self::SUB_MODULES[$first]) && array_key_exists($second, self::SUB_MODULES[$first])) {
            $module = self::SUB_MODULES[$first][$second];
        }
        if ($module === null) {
            return null;
        }
        $isRead = in_array($request->method(), ['GET', 'HEAD'], true);
        if (! $isRead && $first === 'leads' && str_contains($uri, 'follow')) {
            return 'leads.followups';
        }
        $hasRecordParam = collect($request->route()?->parameters() ?? [])->isNotEmpty();

        return $module.'.'.match ($request->method()) {
            'GET', 'HEAD' => 'view',
            'POST' => $hasRecordParam ? 'update' : 'create',
            'DELETE' => 'delete',
            default => 'update',
        };
    }
}
