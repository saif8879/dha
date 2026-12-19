<?php

use App\Http\Controllers\Api\V1\MarketingController;
use App\Http\Controllers\EmployeeInvitationController;
use App\Http\Controllers\Web\Admin\AuthController as PlatformAdminAuthController;
use App\Http\Controllers\Web\Admin\AuthenticationSecurityController;
use App\Http\Controllers\Web\Admin\BrandAmbassadorController as PlatformAdminBrandAmbassadorController;
use App\Http\Controllers\Web\Admin\BrandKitController as PlatformAdminBrandKitController;
use App\Http\Controllers\Web\Admin\CreativeCollectionController as PlatformAdminCreativeCollectionController;
// Web Controllers for Business Admin
use App\Http\Controllers\Web\Admin\BusinessController as PlatformAdminBusinessController;
use App\Http\Controllers\Web\Admin\DashboardController as PlatformAdminDashboardController;
use App\Http\Controllers\Web\Admin\InvoiceController as PlatformAdminInvoiceController;
use App\Http\Controllers\Web\Admin\LeadController as PlatformAdminLeadController;
use App\Http\Controllers\Web\Admin\MobileNavigationController;
use App\Http\Controllers\Web\Admin\OperationsController as PlatformAdminOperationsController;
use App\Http\Controllers\Web\Admin\OrderController as PlatformAdminOrderController;
use App\Http\Controllers\Web\Admin\PlanController as PlatformAdminPlanController;
use App\Http\Controllers\Web\Admin\ReportController as PlatformAdminReportController;
use App\Http\Controllers\Web\Admin\RoleController as PlatformAdminRoleController;
use App\Http\Controllers\Web\Admin\TenantGovernanceController;
use App\Http\Controllers\Web\Admin\TrainingDemoController;
use App\Http\Controllers\Web\Admin\UserController as PlatformAdminUserController;
use App\Http\Controllers\Web\Admin\WebParityAuditController;
use App\Http\Controllers\Web\Admin\WhatsappController as PlatformAdminWhatsappController;
use App\Http\Controllers\Web\BusinessAdmin\AiContentController;
use App\Http\Controllers\Web\BusinessAdmin\AiTrainingController;
use App\Http\Controllers\Web\BusinessAdmin\AuthenticationController;
use App\Http\Controllers\Web\BusinessAdmin\AuthenticationController as BusinessAuthenticationController;
use App\Http\Controllers\Web\BusinessAdmin\BillingCreditsController;
use App\Http\Controllers\Web\BusinessAdmin\BranchesController;
use App\Http\Controllers\Web\BusinessAdmin\BrandAmbassadorMarketplaceController;
use App\Http\Controllers\Web\BusinessAdmin\BusinessSetupController;
use App\Http\Controllers\Web\BusinessAdmin\CustomersController;
use App\Http\Controllers\Web\BusinessAdmin\DashboardController;
use App\Http\Controllers\Web\BusinessAdmin\FeedbackReEngagementController;
use App\Http\Controllers\Web\BusinessAdmin\ImageGenerationController;
// Web Controllers for Super Admin
use App\Http\Controllers\Web\BusinessAdmin\IntegrationsSystemController;
use App\Http\Controllers\Web\BusinessAdmin\KnowledgeCommerceController;
use App\Http\Controllers\Web\BusinessAdmin\LeadsController;
use App\Http\Controllers\Web\BusinessAdmin\MarketingOverviewController;
use App\Http\Controllers\Web\BusinessAdmin\MetaAdsController;
use App\Http\Controllers\Web\BusinessAdmin\MetaCampaignWizardController;
use App\Http\Controllers\Web\BusinessAdmin\MsgKingController;
use App\Http\Controllers\Web\BusinessAdmin\ReportsController as BusinessReportsController;
use App\Http\Controllers\Web\BusinessAdmin\RegistrationOnboardingController;
use App\Http\Controllers\Web\BusinessAdmin\SidebarPreferenceController;
use App\Http\Controllers\Web\BusinessAdmin\TeamAccessController;
use App\Http\Controllers\Web\BusinessAdmin\VideoGenerationController;
use App\Http\Controllers\Web\BusinessAdmin\WebRegistrationController;
use App\Http\Controllers\Web\BusinessAdmin\WhatsappController;
use App\Http\Controllers\Web\BusinessAdmin\OfficialWhatsappController;
use App\Http\Controllers\Web\BusinessAdmin\YouTubePublishingController;
use App\Http\Controllers\Web\SuperAdmin\AiPlatformController;
use App\Http\Controllers\Web\SuperAdmin\BusinessManagementController;
use App\Http\Controllers\Web\SuperAdmin\CreditsController;
use App\Http\Controllers\Web\SuperAdmin\MastersController;
use App\Http\Controllers\Web\SuperAdmin\OperationsSupportController;
use App\Http\Controllers\Web\SuperAdmin\PlansRevenueController;
use App\Http\Controllers\Web\SuperAdmin\PlatformAccessController;
use App\Http\Controllers\Web\SuperAdmin\PlatformDashboardController;
use App\Http\Controllers\Web\SuperAdmin\UserAccessController;
use App\Http\Controllers\Web\SuperAdmin\WhatsappMetaOpsController;
use App\Http\Controllers\Web\GoogleOAuthController;
use App\Http\Controllers\Web\GoogleSyncController;
use App\Http\Controllers\Web\DemoCalendarController;
use App\Http\Controllers\Web\PublicWebsiteController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('integrations/google')->name('google.sync.')
    ->middleware(['auth', 'web.session', 'business.context', 'web.permission:settings.update', 'throttle:40,1,google-sync'])
    ->controller(GoogleSyncController::class)->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::post('accounts/{account}/inspect', 'inspect')->name('inspect');
        Route::post('accounts/{account}/sources', 'save')->name('save');
        Route::delete('accounts/{account}', 'disconnect')->name('disconnect');
        Route::post('sources/{id}', 'action')->name('action');
        Route::post('sources/{id}/campaign', 'campaign')->name('campaign');
    });

Route::middleware('throttle:25,1,google-oauth')->group(function (): void {
    Route::middleware('guest')->group(function (): void {
        Route::get('/auth/google/login', [GoogleOAuthController::class, 'start'])->defaults('flow', 'login')->name('google.redirect');
        Route::get('/auth/google/callback', [GoogleOAuthController::class, 'callback'])->defaults('flow', 'login')->name('google.callback');
    });
    Route::middleware(['auth', 'web.session', 'business.context', 'web.permission:settings.update'])->group(function (): void {
        foreach (['ads', 'sheets'] as $flow) {
            Route::get("/integrations/google-$flow/redirect", [GoogleOAuthController::class, 'start'])
                ->defaults('flow', $flow)->name("integrations.google-$flow.redirect");
            Route::get("/integrations/google-$flow/callback", [GoogleOAuthController::class, 'callback'])
                ->defaults('flow', $flow)->name("integrations.google-$flow.callback");
        }
    });
    Route::middleware(['super-admin', 'web.session'])->group(function (): void {
        Route::get('/admin/demo-bookings/google/settings', [DemoCalendarController::class, 'settings'])->name('admin.demo-bookings.google.settings');
        Route::post('/admin/demo-bookings/google/settings', [DemoCalendarController::class, 'update'])->name('admin.demo-bookings.google.update');
        Route::get('/admin/demo-bookings/google/connect', [GoogleOAuthController::class, 'start'])
            ->defaults('flow', 'calendar')->name('admin.demo-bookings.google.connect');
        Route::get('/admin/demo-bookings/google/callback', [GoogleOAuthController::class, 'callback'])
            ->defaults('flow', 'calendar')->name('admin.demo-bookings.google.callback');
    });
    Route::get('/website/demo/google/booking', [GoogleOAuthController::class, 'start'])
        ->defaults('flow', 'booking')->name('website.demo.google.booking');
    Route::get('/website/demo/google/slots', [DemoCalendarController::class, 'slots'])->name('website.demo.slots');
    Route::post('/website/demo/google/slots', [DemoCalendarController::class, 'book'])->name('website.demo.book');
    Route::get('/website/demo/google/connect', [GoogleOAuthController::class, 'start'])
        ->defaults('flow', 'visitor')->name('website.demo.google.connect');
    Route::get('/website/demo/google/callback', [GoogleOAuthController::class, 'callback'])
        ->defaults('flow', 'visitor')->name('website.demo.google.callback');
    Route::view('/website/demo/google/result', 'website.google-result')->name('website.demo.google.result');
});

Route::view('/payments/instamojo/callback', 'payments.instamojo-return')->name('payments.instamojo.callback');
// A signed return from Razorpay settles the payment at once (the webhook stays the backup).
Route::get('/payments/razorpay/callback', [\App\Http\Controllers\Web\PaymentReturnController::class, 'razorpay'])
    ->middleware('throttle:30,1,payment-return')->name('payments.razorpay.callback');

Route::get('/', [PublicWebsiteController::class, 'home'])->name('home');
Route::prefix('website')->name('website.')->group(function (): void {
    // Old page links go to the matching page or home page section.
    Route::redirect('features', '/#features')->name('features');
    Route::redirect('pricing', '/pricing')->name('pricing');
    Route::redirect('about', '/')->name('about');
    Route::redirect('blogs', '/')->name('blogs.index');
    Route::redirect('contact', '/contact')->name('contact');
    Route::redirect('demo', '/#demo')->name('demo');

    Route::post('demo/send-otp', [PublicWebsiteController::class, 'sendDemoCode'])->middleware('throttle:5,10,website-demo-send')->name('demo.send-otp');
    Route::post('demo/verify-otp', [PublicWebsiteController::class, 'verifyDemoCode'])->middleware('throttle:20,10,website-demo-verify')->name('demo.verify-otp');
    Route::post('demo/request', [PublicWebsiteController::class, 'requestDemo'])->middleware('throttle:10,10,website-demo-request')->name('demo.request');
});

// These forms contain session-bound CSRF tokens and can also show private form data.
Route::get('/login', [AuthenticationController::class, 'showLoginForm'])
    ->middleware('cache.headers:private;no_store')->name('login');
Route::post('/login', [AuthenticationController::class, 'login'])
    ->middleware('throttle:30,1,web-login')->name('admin.authentication.login-email-or-mobile');

// Redirect bookmarks, but accept OTP requests from forms opened before the change.
foreach (['/authentication/login-email-or-mobile', '/admin/authentication/login-email-or-mobile'] as $oldLogin) {
    Route::get($oldLogin, fn (Request $request) => redirect()->away(route('login', $request->query(), false), 301));
    Route::post($oldLogin, [AuthenticationController::class, 'login'])->middleware('throttle:30,1,web-login');
}

Route::view('/privacy-policy', 'website.privacy-policy')->name('website.privacy');
Route::view('/terms', 'website.terms')->name('website.terms');
// The company's other published policies (config/legal.php lists them all).
Route::view('/cookie-policy', 'website.cookie-policy')->name('website.cookies');
Route::view('/acceptable-use-policy', 'website.acceptable-use-policy')->name('website.acceptable-use');
Route::view('/refund-and-cancellation-policy', 'website.refund-policy')->name('website.refunds');
Route::view('/copyright-and-takedown-policy', 'website.copyright-policy')->name('website.copyright');
Route::view('/grievance-redressal-policy', 'website.grievance-policy')->name('website.grievance');
Route::redirect('/terms-of-service', '/terms');
Route::redirect('/cookies', '/cookie-policy');
Route::redirect('/refund-policy', '/refund-and-cancellation-policy');
Route::redirect('/grievance', '/grievance-redressal-policy');
Route::get('/pricing', [PublicWebsiteController::class, 'pricing'])->name('website.pricing-page');
// Help and resources: guides, common questions, how to get help and the policies (the "Resources" menu item).
Route::view('/resources', 'website.resources')->name('website.resources');
Route::get('/contact', [PublicWebsiteController::class, 'contact'])->name('website.contact-us');
Route::post('/contact', [PublicWebsiteController::class, 'sendContactMessage'])
    ->middleware('throttle:5,10,website-contact')->name('website.contact.send');
Route::redirect('/privacy', '/privacy-policy');

Route::redirect('/account-deletion-request', '/admin/integrations-system/account-deletion-request')
    ->name('website.account-deletion-request');

// "Open in app" links. The Android app opens these itself; without the app the same page opens on the website
// (signed-out visitors go through /login first). Only the destinations in App\Support\AppLinks exist.
Route::get('/open/{path?}', [\App\Http\Controllers\Web\AppLinkController::class, 'open'])
    ->where('path', '[a-z0-9\-]+(/[a-z0-9\-]+)*')->middleware('throttle:60,1')->name('app-links.open');

Route::post('/logout', [BusinessAuthenticationController::class, 'logout'])
    ->middleware(['auth', 'web.session'])->name('logout');

Route::put('/settings/language', function (Request $request) {
    $data = $request->validate(['locale' => ['required', 'in:en-IN,hi-Latn-IN']]);
    $request->session()->put('locale', $data['locale']);

    return back();
})->middleware(['auth', 'web.session'])->name('settings.language.update');

Route::middleware(['auth', 'web.session', 'business.context', 'web.permission'])->group(function (): void {
    Route::redirect('/app', '/admin/dashboard/owner-dashboard')->name('user-panel.dashboard');
    Route::redirect('/dashboard', '/admin/dashboard/owner-dashboard')->name('dashboard');
    Route::redirect('/settings/profile', '/admin/authentication/profile-security')->name('profile.edit');

    Route::redirect('/whatsapp/connections', '/admin/whatsapp/whatsapp-inbox');
    Route::redirect('/customers', '/admin/customers/customer-list');
    Route::redirect('/ai-training', '/admin/ai-training/training-session');
    Route::redirect('/ai-provider', '/admin/ai-training/ai-provider-settings');
    Route::redirect('/sales/leads', '/admin/leads/lead-list');
    Route::redirect('/sales/pipeline', '/admin/leads/pipeline-kanban');
    Route::redirect('/catalog', '/admin/ai-content/content-projects');
    Route::redirect('/marketing/library', '/admin/ai-content/generated-assets');
    Route::redirect('/marketing/videos', '/admin/ai-content/video-generation');
    Route::redirect('/marketing/meta-ads', '/admin/meta-ads/campaign-list');
    Route::redirect('/employees', '/admin/team-access/employee-list');
    Route::redirect('/credits', '/admin/billing-credits/credit-wallet');
    // Help & Support (Grievance Redressal Policy): the help icon of the workspace header opens the tickets.
    Route::redirect('/support', '/admin/integrations-system/support-tickets');
    Route::redirect('/integrations', '/admin/integrations-system/integration-connections');
    Route::redirect('/automation/linkedin', '/admin/linkedin');
});
Route::get('/integrations/facebook-lead-ads/callback', [MarketingController::class, 'metaOAuthRedirect'])
    ->name('meta.oauth.compatibility-callback');

// Dedicated platform administration. These routes intentionally use web
// controllers and server-rendered Blade views, never the mobile API controllers.
Route::prefix('admin')->name('platform-admin.')->group(function (): void {
    // The old /admin/login address is deliberately not redirected here.
    Route::get('ganpatibappa.morya2027', [PlatformAdminAuthController::class, 'create'])->name('login');
    Route::post('ganpatibappa.morya2027', [PlatformAdminAuthController::class, 'store'])->middleware('throttle:8,1')->name('login.store');
    Route::middleware(['super-admin', 'web.session'])->group(function (): void {
        Route::get('content-takedowns', [\App\Http\Controllers\Web\Admin\ContentTakedownController::class, 'index'])->name('content-takedowns.index');
        Route::post('content-takedowns', [\App\Http\Controllers\Web\Admin\ContentTakedownController::class, 'store'])->name('content-takedowns.store');
        Route::post('content-takedowns/{takedown}/restore', [\App\Http\Controllers\Web\Admin\ContentTakedownController::class, 'restore'])->name('content-takedowns.restore');
        Route::get('training-demo-timing', [TrainingDemoController::class, 'index'])->name('training-demo.index');
        Route::post('training-demo-timing', [TrainingDemoController::class, 'update'])->name('training-demo.update');
        Route::get('mobile-navigation', [MobileNavigationController::class, 'index'])->name('mobile-navigation.index');
        Route::post('mobile-navigation', [MobileNavigationController::class, 'store'])->name('mobile-navigation.store');
        Route::put('mobile-navigation/{item}', [MobileNavigationController::class, 'update'])->name('mobile-navigation.update');
        Route::get('/', fn () => redirect()->route('platform-admin.dashboard'))->name('home');
        Route::get('dashboard', [PlatformAdminDashboardController::class, 'index'])->name('dashboard');
        Route::get('businesses', [PlatformAdminBusinessController::class, 'index'])->name('businesses.index');
        Route::get('branches', [PlatformAdminBusinessController::class, 'branches'])->name('branches.index');
        Route::get('branches/{branch}', [PlatformAdminBusinessController::class, 'branchShow'])
            ->where('branch', '[0-9]+|[0-9A-HJKMNP-TV-Z]{26}')
            ->name('branches.show');
        Route::get('branches/{branch}/employees', [PlatformAdminBusinessController::class, 'branchEmployees'])
            ->where('branch', '[0-9]+|[0-9A-HJKMNP-TV-Z]{26}')
            ->name('branches.employees');
        Route::get('businesses/{business}', [PlatformAdminBusinessController::class, 'show'])->name('businesses.show');
        Route::patch('businesses/{business}/status', [PlatformAdminBusinessController::class, 'status'])->name('businesses.status');
        Route::post('businesses/{business}/credits', [PlatformAdminBusinessController::class, 'adjustCredits'])->middleware('throttle:30,1,platform-credits')->name('businesses.credits.adjust');
        Route::post('businesses/{business}/whatsapp-broadcast', [PlatformAdminBusinessController::class, 'whatsappBroadcast'])->middleware('throttle:30,1')->name('businesses.whatsapp-broadcast');
        Route::post('businesses/{business}/empire', [PlatformAdminBusinessController::class, 'startEmpire'])->middleware('throttle:10,1,platform-credits')->name('businesses.empire');
        Route::post('businesses/{business}/limit-reviews/{review}', [PlatformAdminBusinessController::class, 'resolveLimitReview'])->whereNumber('review')->name('businesses.limit-reviews.resolve');
        Route::get('users', [PlatformAdminUserController::class, 'index'])->name('users.index');
        Route::get('users/{user}', [PlatformAdminUserController::class, 'show'])->name('users.show');
        Route::patch('users/{user}/status', [PlatformAdminUserController::class, 'status'])->name('users.status');
        Route::get('leads', [PlatformAdminLeadController::class, 'index'])->name('leads.index');
        Route::get('leads/{lead}', [PlatformAdminLeadController::class, 'show'])->where('lead', '[0-9]+|[0-9A-HJKMNP-TV-Z]{26}')->name('leads.show');
        Route::post('leads/{lead}/remarks', [PlatformAdminLeadController::class, 'storeRemark'])->where('lead', '[0-9]+|[0-9A-HJKMNP-TV-Z]{26}')->name('leads.remarks.store');
        Route::get('reports', [PlatformAdminReportController::class, 'index'])->name('reports.index');
        Route::get('reports/source-wise', [PlatformAdminReportController::class, 'sourceWise'])->name('reports.source-wise');
        Route::get('reports/pipeline-status', [PlatformAdminReportController::class, 'pipelineStatus'])->name('reports.pipeline-status');
        Route::get('reports/business-breakdown', [PlatformAdminReportController::class, 'businessBreakdown'])->name('reports.business-breakdown');
        Route::get('reports/acquisition-trends', [PlatformAdminReportController::class, 'acquisitionTrends'])->name('reports.acquisition-trends');
        Route::get('reports/lead-quality', [PlatformAdminReportController::class, 'leadQuality'])->name('reports.lead-quality');
        Route::get('reports/export', [PlatformAdminReportController::class, 'export'])->name('reports.export');
        Route::get('whatsapp-accounts', [PlatformAdminWhatsappController::class, 'index'])->name('whatsapp.index');
        Route::get('whatsapp-accounts/{account}', [PlatformAdminWhatsappController::class, 'show'])->name('whatsapp.show');
        Route::get('whatsapp-kyc', [\App\Http\Controllers\Web\Admin\WhatsappKycController::class, 'index'])->name('whatsapp-kyc.index');
        Route::post('whatsapp-kyc/{kyc}/decide', [\App\Http\Controllers\Web\Admin\WhatsappKycController::class, 'decide'])->name('whatsapp-kyc.decide');
        Route::get('whatsapp-kyc/{kyc}/documents/{index}', [\App\Http\Controllers\Web\Admin\WhatsappKycController::class, 'document'])->whereNumber('index')->name('whatsapp-kyc.document');
        Route::get('roles', [PlatformAdminRoleController::class, 'index'])->name('roles.index');
        Route::post('roles', [PlatformAdminRoleController::class, 'store'])->name('roles.store');
        Route::put('roles/{role}/system-permissions', [PlatformAdminRoleController::class, 'updateSystemPermissions'])->name('roles.system-permissions.update');
        Route::get('ai-operations', [PlatformAdminOperationsController::class, 'ai'])->name('ai');
        Route::get('ai-requests', [PlatformAdminOperationsController::class, 'aiRequests'])->name('ai-requests.index');
        Route::get('ai-requests/{id}', [PlatformAdminOperationsController::class, 'aiRequestShow'])->name('ai-requests.show');
        Route::delete('ai-requests/{id}', [PlatformAdminOperationsController::class, 'aiRequestDestroy'])->name('ai-requests.destroy');
        Route::get('generation-control', [PlatformAdminOperationsController::class, 'generationControl'])->name('generation-control');
        Route::patch('generation-control/models/{model}', [PlatformAdminOperationsController::class, 'updateGenerationModel'])->name('generation-control.models.update');
        Route::get('brand-ambassadors', [PlatformAdminBrandAmbassadorController::class, 'index'])->name('brand-ambassadors.index');
        Route::get('brand-ambassadors/create', [PlatformAdminBrandAmbassadorController::class, 'create'])->name('brand-ambassadors.create');
        Route::post('brand-ambassadors', [PlatformAdminBrandAmbassadorController::class, 'store'])->name('brand-ambassadors.store');
        Route::get('brand-ambassadors/{ambassador}', [PlatformAdminBrandAmbassadorController::class, 'show'])->name('brand-ambassadors.show');
        Route::get('brand-ambassadors/{ambassador}/edit', [PlatformAdminBrandAmbassadorController::class, 'edit'])->name('brand-ambassadors.edit');
        Route::put('brand-ambassadors/{ambassador}', [PlatformAdminBrandAmbassadorController::class, 'update'])->name('brand-ambassadors.update');
        Route::delete('brand-ambassadors/{ambassador}', [PlatformAdminBrandAmbassadorController::class, 'destroy'])->name('brand-ambassadors.destroy');
        Route::get('brand-kits', [PlatformAdminBrandKitController::class, 'index'])->name('brand-kits.index');
        Route::get('brand-kits/create', [PlatformAdminBrandKitController::class, 'create'])->name('brand-kits.create');
        Route::post('brand-kits', [PlatformAdminBrandKitController::class, 'store'])->name('brand-kits.store');
        Route::get('brand-kits/{brandKit}', [PlatformAdminBrandKitController::class, 'show'])->name('brand-kits.show');
        Route::get('brand-kits/{brandKit}/edit', [PlatformAdminBrandKitController::class, 'edit'])->name('brand-kits.edit');
        Route::put('brand-kits/{brandKit}', [PlatformAdminBrandKitController::class, 'update'])->name('brand-kits.update');
        Route::delete('brand-kits/{brandKit}', [PlatformAdminBrandKitController::class, 'destroy'])->name('brand-kits.destroy');
        Route::get('creative-collections', [PlatformAdminCreativeCollectionController::class, 'index'])->name('creative-collections.index');
        Route::get('creative-collections/create', [PlatformAdminCreativeCollectionController::class, 'create'])->name('creative-collections.create');
        Route::post('creative-collections', [PlatformAdminCreativeCollectionController::class, 'store'])->name('creative-collections.store');
        Route::get('creative-collections/{id}/download', [PlatformAdminCreativeCollectionController::class, 'download'])->name('creative-collections.download');
        Route::get('creative-collections/{id}/edit', [PlatformAdminCreativeCollectionController::class, 'edit'])->name('creative-collections.edit');
        Route::put('creative-collections/{id}', [PlatformAdminCreativeCollectionController::class, 'update'])->name('creative-collections.update');
        Route::delete('creative-collections/{id}', [PlatformAdminCreativeCollectionController::class, 'destroy'])->name('creative-collections.destroy');
        Route::get('credits', [PlatformAdminOperationsController::class, 'credits'])->name('credits');
        Route::get('orders', [PlatformAdminOrderController::class, 'index'])->name('orders.index');
        Route::post('orders/reconcile', [PlatformAdminOrderController::class, 'reconcile'])->middleware('throttle:6,1,platform-reconcile')->name('orders.reconcile');
        Route::get('orders/{order}', [PlatformAdminOrderController::class, 'show'])->name('orders.show');
        Route::post('orders/{order}/payments', [PlatformAdminOrderController::class, 'recordPayment'])->name('orders.payments.store');
        Route::get('invoices', [PlatformAdminInvoiceController::class, 'index'])->name('invoices.index');
        Route::post('invoices/generate/{payment}', [PlatformAdminInvoiceController::class, 'generate'])->name('invoices.generate');
        Route::get('invoices/{invoice}', [PlatformAdminInvoiceController::class, 'show'])->name('invoices.show');
        Route::get('invoices/{invoice}/download', [PlatformAdminInvoiceController::class, 'download'])->name('invoices.download');
        Route::get('invoices/{invoice}/preview', [PlatformAdminInvoiceController::class, 'previewPdf'])->name('invoices.preview');
        Route::get('plans', [PlatformAdminPlanController::class, 'index'])->name('plans.index');
        Route::get('plans/{plan}', [PlatformAdminPlanController::class, 'show'])->name('plans.show');
        Route::put('plans/{plan}', [PlatformAdminPlanController::class, 'update'])->name('plans.update');
        Route::get('audit-logs', [PlatformAdminOperationsController::class, 'audit'])->name('audit');
        Route::get('system-health', [PlatformAdminOperationsController::class, 'health'])->name('health');
        Route::get('feature-flags', [PlatformAdminOperationsController::class, 'featureFlags'])->name('feature-flags');
        Route::post('feature-flags', [PlatformAdminOperationsController::class, 'updateFeatureFlag'])->name('feature-flags.update');
        Route::get('web-parity', [WebParityAuditController::class, 'index'])->name('web-parity.index');
        Route::get('web-parity/export', [WebParityAuditController::class, 'export'])->name('web-parity.export');
        Route::get('authentication-security', [AuthenticationSecurityController::class, 'index'])->name('authentication-security.index');
        Route::get('tenant-governance', [TenantGovernanceController::class, 'index'])->name('tenant-governance.index');
        Route::get('memberships', [TenantGovernanceController::class, 'memberships'])->name('memberships.index');
        Route::get('memberships/{id}', [TenantGovernanceController::class, 'membershipShow'])->name('memberships.show');
        Route::get('invitations', [TenantGovernanceController::class, 'invitations'])->name('invitations.index');
        Route::get('invitations/{id}', [TenantGovernanceController::class, 'invitationShow'])->name('invitations.show');
        Route::post('logout', [PlatformAdminAuthController::class, 'destroy'])->name('logout');
        // SECURITY (second pass): authenticator app (two-factor) for super admins.
        Route::get('security/two-factor', [\App\Http\Controllers\Web\Admin\TwoFactorController::class, 'show'])->name('security.two-factor');
        Route::post('security/two-factor', [\App\Http\Controllers\Web\Admin\TwoFactorController::class, 'store'])->middleware('throttle:20,1,platform-2fa')->name('security.two-factor.store');
        Route::delete('security/two-factor', [\App\Http\Controllers\Web\Admin\TwoFactorController::class, 'destroy'])->middleware('throttle:20,1,platform-2fa')->name('security.two-factor.destroy');
    });
});

Route::get('/employee-invitations/{token}', [EmployeeInvitationController::class, 'show'])->name('employee-invitations.show');
Route::post('/employee-invitations/{token}', [EmployeeInvitationController::class, 'accept'])->middleware('throttle:10,1')->name('employee-invitations.accept');
Route::view('/employee-invitations-accepted', 'employee-invitations.success')->name('employee-invitations.success');
// ==========================================
// BUSINESS ADMIN ROUTE GROUP (/admin)
// ==========================================
Route::prefix('admin')->name('admin.')->group(function () {

    // Authentication (001 - 003)
    Route::get('authentication/otp-verification', [AuthenticationController::class, 'showOtpForm'])
        ->middleware('cache.headers:private;no_store')->name('authentication.otp-verification');
    Route::post('authentication/otp-verification', [AuthenticationController::class, 'verifyOtp'])->middleware('throttle:30,1,web-login');
    Route::post('authentication/otp-verification/resend', [AuthenticationController::class, 'resendOtp'])->middleware('throttle:10,1,web-otp-resend')->name('authentication.otp-verification.resend');

    Route::get('authentication/forgot-recover-access', [AuthenticationController::class, 'showForgotForm'])
        ->middleware('cache.headers:private;no_store')->name('authentication.forgot-recover-access');
    Route::post('authentication/forgot-recover-access', [AuthenticationController::class, 'sendRecoveryOtp'])->middleware('throttle:30,1,web-login');

    // Registration & Onboarding (007 - 013)
    Route::get('registration-onboarding/registration-start', [WebRegistrationController::class, 'show'])
        ->middleware('cache.headers:private;no_store')->name('registration-onboarding.registration-start');
    Route::post('registration-onboarding/registration-start', [WebRegistrationController::class, 'store'])->middleware('throttle:30,1,web-register');

    Route::get('registration-onboarding/verify-email-and-mobile', [WebRegistrationController::class, 'verifyForm'])
        ->middleware('cache.headers:private;no_store')->name('registration-onboarding.verify-email-and-mobile');
    Route::post('registration-onboarding/verify-email-and-mobile', [WebRegistrationController::class, 'verify'])->middleware('throttle:30,1,web-register');
    Route::post('registration-onboarding/verify-email-and-mobile/resend', [WebRegistrationController::class, 'resendOtp'])->middleware('throttle:10,1,web-otp-resend')->name('registration-onboarding.verify-email-and-mobile.resend');

    Route::get('registration-onboarding/organization-setup', [RegistrationOnboardingController::class, 'showOrgSetup'])->name('registration-onboarding.organization-setup');
    Route::post('registration-onboarding/organization-setup', [RegistrationOnboardingController::class, 'processOrgSetup']);

    Route::get('registration-onboarding/customer-source-selection', [RegistrationOnboardingController::class, 'showCustomerSources'])->name('registration-onboarding.customer-source-selection');
    Route::post('registration-onboarding/customer-source-selection', [RegistrationOnboardingController::class, 'processCustomerSources']);

    Route::get('registration-onboarding/active-dhanode-tools', [RegistrationOnboardingController::class, 'showActiveTools'])->name('registration-onboarding.active-dhanode-tools');
    Route::post('registration-onboarding/active-dhanode-tools', [RegistrationOnboardingController::class, 'processActiveTools']);

    Route::get('registration-onboarding/discovery-source-company-role', [RegistrationOnboardingController::class, 'showDiscovery'])->name('registration-onboarding.discovery-source-company-role');
    Route::post('registration-onboarding/discovery-source-company-role', [RegistrationOnboardingController::class, 'processDiscovery']);

    Route::get('registration-onboarding/registration-complete', [RegistrationOnboardingController::class, 'showComplete'])->name('registration-onboarding.registration-complete');

    // Authenticated Business Admin Actions (004-006, 014-064, 088-162)
    Route::middleware(['auth', 'web.session', 'business.context', 'web.permission'])->group(function (): void {
        Route::get('authentication/session-device-management', [AuthenticationController::class, 'showSessions'])->name('authentication.session-device-management');
        Route::post('authentication/session-device-management/{id}/revoke', [AuthenticationController::class, 'revokeSession']);
        Route::post('authentication/session-device-management/revoke-others', [AuthenticationController::class, 'revokeOtherSessions'])->middleware('throttle:10,1')->name('authentication.session-device-management.revoke-others');

        Route::get('authentication/profile-security', [AuthenticationController::class, 'showProfile'])->name('authentication.profile-security');
        Route::post('authentication/profile-security', [AuthenticationController::class, 'updateProfile'])->middleware('throttle:10,1,profile-contact');
        Route::post('authentication/profile-security/verify-contact', [AuthenticationController::class, 'verifyContactChange'])->middleware('throttle:10,1,profile-contact-verify')->name('authentication.profile-security.verify-contact');
        Route::post('authentication/profile-security/cancel-contact', [AuthenticationController::class, 'cancelContactChange'])->name('authentication.profile-security.cancel-contact');
        Route::post('authentication/2fa/reminder/dismiss', [AuthenticationController::class, 'dismissTwoFactorReminder'])->name('authentication.2fa.reminder.dismiss');
        Route::get('authentication/2fa/setup', [AuthenticationController::class, 'setupTwoFactor'])->name('authentication.2fa.setup');
        Route::post('authentication/2fa/verify', [AuthenticationController::class, 'verifyTwoFactor'])->name('authentication.2fa.verify');
        Route::delete('authentication/2fa', [AuthenticationController::class, 'disableTwoFactor'])->name('authentication.2fa.disable');
        Route::get('authentication/2fa/recovery-codes', [AuthenticationController::class, 'recoveryCodes'])->name('authentication.2fa.recovery-codes');

        Route::get('authentication/notification-preferences', [AuthenticationController::class, 'showNotifications'])->name('authentication.notification-preferences');
        Route::post('authentication/notification-preferences', [AuthenticationController::class, 'updateNotifications']);
        Route::get('authentication/display-preferences', [AuthenticationController::class, 'showDisplayPreferences'])->name('authentication.display-preferences');
        Route::post('authentication/display-preferences', [AuthenticationController::class, 'updateDisplayPreferences']);
        Route::put('authentication/sidebar-preferences', [SidebarPreferenceController::class, 'update'])->middleware('throttle:120,1')->name('authentication.sidebar-preferences');

        // Business Setup (014 - 020)
        Route::get('business-setup/create-business', [BusinessSetupController::class, 'createBusiness'])->name('business-setup.create-business');
        Route::post('business-setup/create-business', [BusinessSetupController::class, 'storeBusiness']);
        Route::get('business-setup/business-profile', [BusinessSetupController::class, 'showProfile'])->name('business-setup.business-profile');
        Route::post('business-setup/business-profile', [BusinessSetupController::class, 'updateProfile']);
        Route::get('business-setup/business-address', [BusinessSetupController::class, 'showAddress'])->name('business-setup.business-address');
        Route::post('business-setup/business-address', [BusinessSetupController::class, 'updateAddress']);
        Route::get('business-setup/business-social-links', [BusinessSetupController::class, 'showSocialLinks'])->name('business-setup.business-social-links');
        Route::post('business-setup/business-social-links', [BusinessSetupController::class, 'updateSocialLinks']);
        Route::get('business-setup/business-working-hours', [BusinessSetupController::class, 'showWorkingHours'])->name('business-setup.business-working-hours');
        Route::post('business-setup/business-working-hours', [BusinessSetupController::class, 'updateWorkingHours']);
        Route::get('business-setup/business-settings', [BusinessSetupController::class, 'showSettings'])->name('business-setup.business-settings');
        Route::post('business-setup/business-settings', [BusinessSetupController::class, 'updateSettings']);
        Route::get('business-setup/website-auto-fill-scrape-result', [BusinessSetupController::class, 'showScrapeResult'])->name('business-setup.website-auto-fill-scrape-result');
        Route::get('business-setup/business-switcher', [BusinessSetupController::class, 'showSwitcher'])->name('business-setup.business-switcher');
        Route::post('business-setup/business-switcher/{id}', [BusinessSetupController::class, 'switchBusiness']);

        // Dashboards (021 - 024)
        Route::get('dashboard/owner-dashboard', [DashboardController::class, 'showOwnerDashboard'])->name('dashboard.owner-dashboard');
        Route::get('dashboard/owner-dashboard/metrics', [DashboardController::class, 'ownerMetrics'])->middleware('throttle:120,1')->name('dashboard.owner-metrics');
        Route::get('dashboard/branch-manager-dashboard', [DashboardController::class, 'showBranchManagerDashboard'])->name('dashboard.branch-manager-dashboard');
        Route::get('dashboard/employee-dashboard', [DashboardController::class, 'showEmployeeDashboard'])->name('dashboard.employee-dashboard');
        Route::get('dashboard/analytics-drill-down', [DashboardController::class, 'showAnalyticsDrilldown'])->name('dashboard.analytics-drill-down');
        Route::view('voice-calling', 'admin.voice-calling')->middleware('web.permission:voice.view')->name('voice-calling');
        // Marketing overview: a summary of the channels below that the person's role can open.
        Route::get('marketing', MarketingOverviewController::class)->name('marketing');
        Route::view('linkedin', 'admin.linkedin')->middleware('web.permission:linkedin.view')->name('linkedin');
        // Instagram, Threads and the shared social Content Studio (screens call /api/v1/businesses/{id}/social).
        Route::view('social', 'admin.social')->middleware('web.permission:social.view')->name('social');
        Route::view('instagram', 'admin.instagram')->middleware('web.permission:social.view')->name('instagram');
        Route::view('threads', 'admin.threads')->middleware('web.permission:social.view')->name('threads');
        Route::get('social/conversations/{conversation}/messages', [\App\Http\Controllers\Web\BusinessAdmin\SocialInboxWebController::class, 'messages'])->middleware('web.permission:social.inbox')->name('social.messages');
        Route::post('social/conversations/{conversation}/messages', [\App\Http\Controllers\Web\BusinessAdmin\SocialInboxWebController::class, 'send'])->middleware(['web.permission:social.inbox', 'throttle:60,1'])->name('social.messages.send');
        Route::post('social/conversations/{conversation}/read', [\App\Http\Controllers\Web\BusinessAdmin\SocialInboxWebController::class, 'read'])->middleware('web.permission:social.inbox')->name('social.read');
        Route::prefix('youtube')->name('youtube.')->middleware('web.permission:videos.create')->group(function (): void {
            Route::get('/', [YouTubePublishingController::class, 'index'])->name('index');
            Route::post('connect', [YouTubePublishingController::class, 'connect'])->middleware('throttle:10,1')->name('connect');
            Route::post('disconnect', [YouTubePublishingController::class, 'disconnect'])->middleware('throttle:10,1')->name('disconnect');
            Route::post('uploads', [YouTubePublishingController::class, 'store'])->middleware('throttle:10,1')->name('store');
            Route::post('uploads/{post}/retry', [YouTubePublishingController::class, 'retry'])->middleware('throttle:10,1')->name('retry');
        });

        // Leads Module (025 - 043)
        Route::get('business-reports', [BusinessReportsController::class, 'index'])->name('business-reports.index');
        Route::get('business-reports/performance-review', [BusinessReportsController::class, 'performanceReview'])->name('business-reports.performance');
        Route::get('business-reports/export', [BusinessReportsController::class, 'export'])->name('business-reports.export');
        Route::get('leads/lead-list', [LeadsController::class, 'index'])->name('leads.lead-list');
        Route::get('leads/create-lead', [LeadsController::class, 'create'])->name('leads.create-lead');
        Route::post('leads/create-lead', [LeadsController::class, 'store']);
        Route::get('leads/lead-details/{id}', [LeadsController::class, 'show'])->name('leads.lead-details');
        Route::get('leads/edit-lead/{id}', [LeadsController::class, 'edit'])->name('leads.edit-lead');
        Route::post('leads/edit-lead/{id}', [LeadsController::class, 'update']);
        Route::post('leads/lead-details/{id}/merge', [LeadsController::class, 'merge'])->name('leads.merge');
        Route::post('leads/lead-details/{id}/customer', [LeadsController::class, 'chooseCustomer'])->name('leads.customer');
        Route::post('leads/lead-details/{id}/assign', [LeadsController::class, 'assign'])->name('leads.assign');
        Route::post('leads/lead-details/{id}/remarks', [LeadsController::class, 'addRemark'])->name('leads.remarks.store');
        Route::post('leads/lead-details/{id}/activities', [LeadsController::class, 'addActivity'])->name('leads.activities.store');
        Route::post('leads/lead-details/{id}/call-summary/draft', [LeadsController::class, 'draftCallSummary'])->middleware('throttle:20,1')->name('leads.call-summary.draft');
        Route::post('leads/lead-details/{id}/call-summary', [LeadsController::class, 'storeCallSummary'])->name('leads.call-summary.store');
        Route::post('leads/lead-details/{id}/followups', [\App\Http\Controllers\Web\BusinessAdmin\FollowupController::class, 'store'])->name('leads.followups.store');
        Route::post('leads/followups/{followup}', [\App\Http\Controllers\Web\BusinessAdmin\FollowupController::class, 'update'])->name('leads.followups.update');
        Route::post('leads/lead-details/{id}/status', [LeadsController::class, 'changeStatus'])->name('leads.status');
        Route::post('leads/lead-details/{id}/progress', [LeadsController::class, 'updateProgress'])->name('leads.progress');
        Route::post('leads/lead-details/{id}/contact/{channel}', [LeadsController::class, 'logContact'])->whereIn('channel', ['call', 'whatsapp', 'email'])->name('leads.contact');
        Route::get('leads/pipeline-kanban', [LeadsController::class, 'kanban'])->name('leads.pipeline-kanban');
        Route::get('leads/lead-assignment', [LeadsController::class, 'assignment'])->name('leads.lead-assignment');
        Route::get('leads/assignment-rules', [LeadsController::class, 'assignmentRules'])->name('leads.assignment-rules');
        Route::get('leads/lead-activity-timeline/{id}', [LeadsController::class, 'activityTimeline'])->name('leads.lead-activity-timeline');
        Route::get('leads/lead-remarks/{id}', [LeadsController::class, 'remarks'])->name('leads.lead-remarks');
        Route::get('leads/follow-up-calendar', [\App\Http\Controllers\Web\BusinessAdmin\FollowupController::class, 'index'])->name('leads.follow-up-calendar');
        Route::get('leads/create-follow-up', [\App\Http\Controllers\Web\BusinessAdmin\FollowupController::class, 'index'])->name('leads.create-follow-up');
        Route::get('leads/lead-tags', [LeadsController::class, 'tags'])->name('leads.lead-tags');
        Route::get('leads/custom-fields', [LeadsController::class, 'customFields'])->name('leads.custom-fields');
        Route::get('leads/lead-import', [LeadsController::class, 'showImport'])->name('leads.lead-import');
        Route::get('leads/import-mapping-validation', [LeadsController::class, 'showImportMapping'])->name('leads.import-mapping-validation');
        Route::get('leads/import-job-result', [LeadsController::class, 'showImportResult'])->name('leads.import-job-result');
        Route::get('leads/lead-export', [LeadsController::class, 'showExport'])->name('leads.lead-export');
        Route::get('leads/lead-export/download', [LeadsController::class, 'export'])->middleware('throttle:20,1')->name('leads.lead-export.download');
        Route::get('leads/lost-lead-reason', [LeadsController::class, 'showLostReasons'])->name('leads.lost-lead-reason');
        // SECURITY (second pass): this changes a lead, so it is POST (needs the CSRF token and the leads update
        // permission). As a GET link it could be fired from another website and by view-only staff.
        Route::post('leads/convert-lead-to-customer/{id}', [LeadsController::class, 'convertToCustomer'])->name('leads.convert-lead-to-customer');

        // Customers Module (044 - 051)
        Route::get('customers/customer-list', [CustomersController::class, 'index'])->name('customers.customer-list');
        Route::get('customers/customer-details/{id}', [CustomersController::class, 'show'])->name('customers.customer-details');
        Route::get('customers/create-edit-customer', [CustomersController::class, 'create'])->name('customers.create-edit-customer');
        Route::post('customers/create-edit-customer', [CustomersController::class, 'store'])->name('customers.store');
        Route::get('customers/{id}/edit', [CustomersController::class, 'edit'])->name('customers.edit');
        Route::put('customers/{id}', [CustomersController::class, 'update'])->name('customers.update');
        Route::delete('customers/{id}', [CustomersController::class, 'destroy'])->name('customers.destroy');
        Route::get('customers/customer-preferences-consent/{id}', [CustomersController::class, 'preferences'])->name('customers.customer-preferences-consent');
        Route::post('customers/customer-preferences-consent/{id}', [CustomersController::class, 'updatePreferences'])->name('customers.customer-preferences-consent.update');
        Route::get('customers/customer-special-dates/{id}', [CustomersController::class, 'specialDates'])->name('customers.customer-special-dates');
        Route::post('customers/customer-special-dates/{id}', [CustomersController::class, 'storeSpecialDate'])->name('customers.customer-special-dates.store');
        Route::put('customers/customer-special-dates/{id}/{dateId}', [CustomersController::class, 'updateSpecialDate'])->name('customers.customer-special-dates.update');
        Route::delete('customers/customer-special-dates/{id}/{dateId}', [CustomersController::class, 'destroySpecialDate'])->name('customers.customer-special-dates.destroy');
        Route::get('customers/customer-services-history/{id}', [CustomersController::class, 'servicesHistory'])->name('customers.customer-services-history');
        Route::get('customers/services/{serviceId}/pdf', [CustomersController::class, 'downloadServicePdf'])->name('customers.services.pdf');
        Route::get('customers/{id}/services-history-pdf', [CustomersController::class, 'downloadServicesSummaryPdf'])->name('customers.services.summary-pdf');
        Route::get('customers/customer-import-export', [CustomersController::class, 'importExport'])->name('customers.customer-import-export');
        Route::post('customers/customer-import', [CustomersController::class, 'import'])->name('customers.import');
        Route::get('customers/customer-export', [CustomersController::class, 'export'])->name('customers.export');
        Route::get('customers/customer-segments', [CustomersController::class, 'segments'])->name('customers.customer-segments');

        // WhatsApp Module (052 - 064)
        Route::get('whatsapp/whatsapp-accounts', [WhatsappController::class, 'accounts'])->name('whatsapp.whatsapp-accounts');
        Route::get('whatsapp/connect-whatsapp-account', [WhatsappController::class, 'connect'])->name('whatsapp.connect-whatsapp-account');
        Route::post('whatsapp/qr-session', [WhatsappController::class, 'startQrSession'])->name('whatsapp.qr-session');
        Route::get('whatsapp/qr-session/{instance}/status', [WhatsappController::class, 'qrSessionStatus'])->name('whatsapp.qr-session.status');
        Route::get('whatsapp/account-health-sync', [WhatsappController::class, 'healthSync'])->name('whatsapp.account-health-sync');
        Route::get('whatsapp/whatsapp-inbox', [WhatsappController::class, 'inbox'])->name('whatsapp.whatsapp-inbox');
        Route::post('whatsapp/ai-reply', [WhatsappController::class, 'updateAiReply'])->name('whatsapp.ai-reply');
        Route::get('whatsapp/unread-count', [WhatsappController::class, 'unreadCount'])->name('whatsapp.unread-count');
        Route::get('whatsapp/conversations', [WhatsappController::class, 'conversationList'])->name('whatsapp.conversations');
        Route::get('whatsapp/conversations/{conversation}/messages', [WhatsappController::class, 'messages'])->name('whatsapp.messages');
        Route::post('whatsapp/conversations/{conversation}/messages', [WhatsappController::class, 'sendMessage'])->name('whatsapp.messages.send');
        Route::post('whatsapp/conversations/{conversation}/read', [WhatsappController::class, 'markRead'])->name('whatsapp.read');
        Route::get('whatsapp/conversations/{conversation}/messages/{message}/media', [WhatsappController::class, 'media'])->name('whatsapp.media');
        Route::post('whatsapp/conversations/{conversation}/takeover', [WhatsappController::class, 'takeover'])->name('whatsapp.takeover');
        Route::post('whatsapp/conversations/{conversation}/release-to-ai', [WhatsappController::class, 'releaseToAi'])->name('whatsapp.release-to-ai');
        Route::post('whatsapp/accounts/{account}/disconnect', [WhatsappController::class, 'disconnect'])->name('whatsapp.disconnect');
        Route::post('whatsapp/accounts/{account}/default', [WhatsappController::class, 'setDefault'])->name('whatsapp.default');
        Route::post('whatsapp/cloud/complete', [WhatsappController::class, 'completeCloudSignup'])->name('whatsapp.cloud.complete');
        Route::post('whatsapp/accounts/{account}/refresh-status', [WhatsappController::class, 'refreshCloudStatus'])->name('whatsapp.cloud.refresh');
        // Official WhatsApp: KYC with Dhanode first, then Meta's Embedded Signup.
        Route::get('whatsapp/official', [OfficialWhatsappController::class, 'index'])->name('whatsapp.official');
        Route::post('whatsapp/official/kyc', [OfficialWhatsappController::class, 'submitKyc'])->middleware('throttle:10,60,whatsapp-kyc')->name('whatsapp.official.kyc');
        Route::get('whatsapp/official/kyc/{kyc}/documents/{index}', [OfficialWhatsappController::class, 'document'])->whereNumber('index')->name('whatsapp.official.document');
        Route::get('whatsapp/conversation-details/{id}', [WhatsappController::class, 'conversationDetails'])->name('whatsapp.conversation-details');
        Route::get('whatsapp/message-composer', [WhatsappController::class, 'composer'])->name('whatsapp.message-composer');
        Route::get('whatsapp/msgking', [MsgKingController::class, 'index'])->name('whatsapp.msgking');
        Route::post('whatsapp/msgking/send', [MsgKingController::class, 'send'])->name('whatsapp.msgking.send');
        Route::post('whatsapp/msgking/bulk', [MsgKingController::class, 'bulk'])->name('whatsapp.msgking.bulk');
        Route::get('whatsapp/msgking/campaigns/{campaign}', [MsgKingController::class, 'campaign'])->name('whatsapp.msgking.campaign');
        Route::get('whatsapp/msgking/campaigns/{campaign}/export', [MsgKingController::class, 'export'])->name('whatsapp.msgking.campaign.export');
        Route::get('whatsapp/media-attachments', [WhatsappController::class, 'mediaAttachments'])->name('whatsapp.media-attachments');
        Route::get('whatsapp/template-list', [WhatsappController::class, 'templates'])->name('whatsapp.template-list');
        Route::get('whatsapp/create-edit-template', [WhatsappController::class, 'createTemplate'])->name('whatsapp.create-edit-template');
        Route::get('whatsapp/template-approval-status', [WhatsappController::class, 'templateApprovalStatus'])->name('whatsapp.template-approval-status');
        Route::get('whatsapp/human-takeover-assignment', [WhatsappController::class, 'humanTakeover'])->name('whatsapp.human-takeover-assignment');
        Route::get('whatsapp/webhook-event-monitor', [WhatsappController::class, 'webhookMonitor'])->name('whatsapp.webhook-event-monitor');
        Route::get('whatsapp/whatsapp-automation-rules', [WhatsappController::class, 'automationRules'])->name('whatsapp.whatsapp-automation-rules');

        // Team & Access Module (065 - 077)
        Route::get('team-access/employee-list', [TeamAccessController::class, 'index'])->name('team-access.employee-list');
        Route::get('team-access/invite-employee', [TeamAccessController::class, 'invite'])->name('team-access.invite-employee');
        Route::post('team-access/invite-employee', [TeamAccessController::class, 'sendInvitation']);
        Route::get('team-access/employee-details/{id}', [TeamAccessController::class, 'show'])->name('team-access.employee-details');
        Route::get('team-access/edit-employee/{id}', [TeamAccessController::class, 'edit'])->name('team-access.edit-employee');
        Route::put('team-access/edit-employee/{id}', [TeamAccessController::class, 'update'])->name('team-access.update-employee');
        Route::get('team-access/departments', [TeamAccessController::class, 'departments'])->name('team-access.departments');
        Route::get('team-access/roles', [TeamAccessController::class, 'roles'])->name('team-access.roles');
        Route::get('team-access/roles/create', [TeamAccessController::class, 'createRole'])->name('team-access.roles.create');
        Route::post('team-access/roles', [TeamAccessController::class, 'storeRole'])->name('team-access.roles.store');
        Route::get('team-access/role-permissions/{id}', [TeamAccessController::class, 'rolePermissions'])->name('team-access.role-permissions');
        Route::put('team-access/role-permissions/{id}', [TeamAccessController::class, 'updateRole'])->name('team-access.roles.update');
        Route::get('team-access/user-permission-overrides/{id}', [TeamAccessController::class, 'userOverrides'])->name('team-access.user-permission-overrides');
        Route::put('team-access/user-permission-overrides/{id}', [TeamAccessController::class, 'saveUserOverrides'])->name('team-access.user-permission-overrides.update');
        Route::get('team-access/employee-availability', [TeamAccessController::class, 'availability'])->name('team-access.employee-availability');
        Route::get('team-access/employee-schedules', [TeamAccessController::class, 'schedules'])->name('team-access.employee-schedules');
        Route::get('team-access/employee-performance', [TeamAccessController::class, 'performance'])->name('team-access.employee-performance');
        Route::get('team-access/employee-ratings', [TeamAccessController::class, 'ratings'])->name('team-access.employee-ratings');
        Route::get('team-access/invitation-status', [TeamAccessController::class, 'invitationStatus'])->name('team-access.invitation-status');

        // Branches Module (078 - 087)
        Route::get('branches/branch-list', [BranchesController::class, 'index'])->name('branches.branch-list');
        Route::get('branches/create-branch', [BranchesController::class, 'create'])->name('branches.create-branch');
        Route::post('branches/create-branch', [BranchesController::class, 'store']);
        Route::get('branches/branch-details/{id}', [BranchesController::class, 'show'])->name('branches.branch-details');
        Route::get('branches/edit-branch/{id}', [BranchesController::class, 'edit'])->name('branches.edit-branch');
        Route::post('branches/edit-branch/{id}', [BranchesController::class, 'update']);
        Route::delete('branches/{id}', [BranchesController::class, 'destroy'])->name('branches.destroy');
        Route::get('branches/branch-address/{id}', [BranchesController::class, 'address'])->name('branches.branch-address');
        Route::get('branches/branch-working-hours/{id}', [BranchesController::class, 'workingHours'])->name('branches.branch-working-hours');
        Route::get('branches/assign-branch-manager/{id}', [BranchesController::class, 'assignManager'])->name('branches.assign-branch-manager');
        Route::post('branches/assign-branch-manager/{id}', [BranchesController::class, 'processAssignManager']);
        Route::get('branches/branch-team/{id}', [BranchesController::class, 'team'])->name('branches.branch-team');
        Route::get('branches/branch-performance/{id}', [BranchesController::class, 'performance'])->name('branches.branch-performance');
        Route::get('branches/branch-switcher', [BranchesController::class, 'showSwitcher'])->name('branches.branch-switcher');
        Route::post('branches/branch-switcher/{id}', [BranchesController::class, 'switchBranch']);

        // AI Training Module (088 - 101)
        Route::get('ai-training/ai-readiness-dashboard', [AiTrainingController::class, 'readinessDashboard'])->name('ai-training.ai-readiness-dashboard');
        Route::get('ai-training/ai-provider-settings', [AiTrainingController::class, 'providerSettings'])->name('ai-training.ai-provider-settings');
        Route::get('ai-training/training-categories', [AiTrainingController::class, 'categories'])->name('ai-training.training-categories');
        Route::get('ai-training/training-questions', [AiTrainingController::class, 'questions'])->name('ai-training.training-questions');
        Route::get('ai-training/training-session', [AiTrainingController::class, 'session'])->name('ai-training.training-session');
        Route::post('ai-training/training-session/start', [AiTrainingController::class, 'start'])->name('ai-training.start');
        Route::post('ai-training/training-session/{session}/next-question', [AiTrainingController::class, 'nextQuestion'])->name('ai-training.next-question');
        Route::post('ai-training/training-session/{session}/answer', [AiTrainingController::class, 'saveAnswer'])->name('ai-training.answer');
        Route::post('ai-training/training-session/{session}/publish', [AiTrainingController::class, 'publish'])->name('ai-training.publish');
        Route::post('ai-training/training-session/{session}/test', [AiTrainingController::class, 'test'])->middleware('throttle:20,1')->name('ai-training.test');
        Route::post('ai-training/training-session/{session}/approve', [AiTrainingController::class, 'approve'])->name('ai-training.approve');
        Route::get('ai-training/training-answers', [AiTrainingController::class, 'answers'])->name('ai-training.training-answers');
        Route::put('ai-training/training-answers/{answer}', [AiTrainingController::class, 'updateAnswer'])->name('ai-training.answers.update');
        Route::get('ai-training/knowledge-sources', [AiTrainingController::class, 'knowledgeSources'])->name('ai-training.knowledge-sources');
        Route::get('ai-training/upload-knowledge-document', [AiTrainingController::class, 'uploadDocument'])->name('ai-training.upload-knowledge-document');
        Route::post('ai-training/upload-knowledge-document', [AiTrainingController::class, 'storeDocument'])->name('ai-training.documents.store');
        Route::get('ai-training/knowledge-sources/{source}/status', [AiTrainingController::class, 'documentStatusJson'])->name('ai-training.document-status-json');
        Route::get('ai-training/website-knowledge-sync', [AiTrainingController::class, 'websiteSync'])->name('ai-training.website-knowledge-sync');
        Route::post('ai-training/website-knowledge-sync', [AiTrainingController::class, 'storeWebsite'])->middleware('throttle:10,1')->name('ai-training.website.store');
        Route::post('ai-training/knowledge-sources/{source}/approve', [AiTrainingController::class, 'approveSource'])->name('ai-training.sources.approve');
        Route::delete('ai-training/knowledge-sources/{source}', [AiTrainingController::class, 'removeSource'])->name('ai-training.sources.delete');
        Route::get('ai-training/document-processing-status', [AiTrainingController::class, 'documentStatus'])->name('ai-training.document-processing-status');
        Route::get('ai-training/knowledge-chunk-search', [AiTrainingController::class, 'chunkSearch'])->name('ai-training.knowledge-chunk-search');
        Route::get('ai-training/test-ai-playground', [AiTrainingController::class, 'playground'])->name('ai-training.test-ai-playground');
        Route::get('ai-training/ai-generation-history', [AiTrainingController::class, 'generationHistory'])->name('ai-training.ai-generation-history');
        Route::get('ai-training/ai-lead-analysis', [AiTrainingController::class, 'leadAnalysis'])->name('ai-training.ai-lead-analysis');

        // Feedback & Re-engagement (102 - 113)
        Route::get('feedback-re-engagement/feedback-forms', [FeedbackReEngagementController::class, 'forms'])->name('feedback-re-engagement.feedback-forms');
        Route::get('feedback-re-engagement/create-feedback-form', [FeedbackReEngagementController::class, 'createForm'])->name('feedback-re-engagement.create-feedback-form');
        Route::get('feedback-re-engagement/feedback-requests', [FeedbackReEngagementController::class, 'requests'])->name('feedback-re-engagement.feedback-requests');
        Route::get('feedback-re-engagement/feedback-response-details/{id}', [FeedbackReEngagementController::class, 'responseDetails'])->name('feedback-re-engagement.feedback-response-details');
        Route::get('feedback-re-engagement/nps-sentiment-dashboard', [FeedbackReEngagementController::class, 'npsDashboard'])->name('feedback-re-engagement.nps-sentiment-dashboard');
        Route::get('feedback-re-engagement/re-engagement-scores', [FeedbackReEngagementController::class, 'scores'])->name('feedback-re-engagement.re-engagement-scores');
        Route::get('feedback-re-engagement/customer-re-engagement-segments', [FeedbackReEngagementController::class, 'segments'])->name('feedback-re-engagement.customer-re-engagement-segments');
        Route::get('feedback-re-engagement/re-engagement-campaigns', [FeedbackReEngagementController::class, 'campaigns'])->name('feedback-re-engagement.re-engagement-campaigns');
        Route::get('feedback-re-engagement/create-campaign', [FeedbackReEngagementController::class, 'createCampaign'])->name('feedback-re-engagement.create-campaign');
        Route::get('feedback-re-engagement/campaign-customer-status', [FeedbackReEngagementController::class, 'campaignCustomerStatus'])->name('feedback-re-engagement.campaign-customer-status');
        Route::get('feedback-re-engagement/greeting-automations', [FeedbackReEngagementController::class, 'greetingAutomations'])->name('feedback-re-engagement.greeting-automations');
        Route::get('feedback-re-engagement/scheduled-customer-messages', [FeedbackReEngagementController::class, 'scheduledMessages'])->name('feedback-re-engagement.scheduled-customer-messages');

        // AI Content Studio (114 - 123)
        Route::get('ai-content/content-projects', [AiContentController::class, 'projects'])->name('ai-content.content-projects');
        Route::get('ai-content/create-content-project', [AiContentController::class, 'createProject'])->name('ai-content.create-content-project');
        Route::get('ai-content/prompt-studio', [AiContentController::class, 'promptStudio'])->name('ai-content.prompt-studio');
        Route::post('ai-content/prompt-studio/test', [AiContentController::class, 'testPrompt'])->middleware('throttle:20,1,prompt-studio-test')->name('ai-content.prompt-studio.test');
        Route::get('ai-content/generated-assets', [AiContentController::class, 'assets'])->name('ai-content.generated-assets');
        Route::get('ai-content/asset-preview-download/{id}', [AiContentController::class, 'previewAsset'])->name('ai-content.asset-preview-download');
        Route::get('ai-content/brand-kits', [AiContentController::class, 'brandKits'])->name('ai-content.brand-kits');
        Route::post('ai-content/brand-kits', [AiContentController::class, 'storeBrandKit'])->name('ai-content.brand-kits.store');
        Route::post('ai-content/brand-kits/{kit}', [AiContentController::class, 'updateBrandKit'])->whereNumber('kit')->name('ai-content.brand-kits.update');
        Route::get('ai-content/create-edit-brand-kit/{kit?}', [AiContentController::class, 'createBrandKit'])->whereNumber('kit')->name('ai-content.create-edit-brand-kit');
        Route::get('ai-content/image-generation', [AiContentController::class, 'imageGen'])->name('ai-content.image-generation');
        Route::get('ai-content/image-generation/configuration', [ImageGenerationController::class, 'configuration'])->name('ai-content.image-generation.configuration');
        Route::post('ai-content/image-generation/jobs', [ImageGenerationController::class, 'enqueue'])->name('ai-content.image-generation.jobs.store');
        Route::get('ai-content/image-generation/jobs/{job}', [ImageGenerationController::class, 'status'])->name('ai-content.image-generation.jobs.show');
        Route::get('ai-content/image-library', [ImageGenerationController::class, 'library'])->name('ai-content.image-library');
        Route::get('ai-content/image-library/{asset}', [ImageGenerationController::class, 'show'])->name('ai-content.image-library.show');
        Route::get('ai-content/image-library/{asset}/download', [ImageGenerationController::class, 'download'])->name('ai-content.image-library.download');
        Route::get('ai-content/video-generation', [AiContentController::class, 'videoGen'])->middleware('web.permission:videos.view')->name('ai-content.video-generation');
        Route::post('ai-content/video-generation/jobs', [VideoGenerationController::class, 'enqueue'])->defaults('experience', 'video')->middleware('web.permission:videos.create')->name('ai-content.video-generation.jobs.store');
        Route::get('ai-content/video-generation/jobs/{job}', [VideoGenerationController::class, 'status'])->whereNumber('job')->middleware('web.permission:videos.view')->name('ai-content.video-generation.jobs.show');
        Route::get('ai-content/motion-studio', [AiContentController::class, 'motionStudio'])->middleware('web.permission:videos.view')->name('ai-content.motion-studio');
        Route::post('ai-content/motion-studio/jobs', [VideoGenerationController::class, 'enqueue'])->defaults('experience', 'motion')->middleware('web.permission:videos.create')->name('ai-content.motion-studio.jobs.store');
        Route::get('ai-content/motion-studio/jobs/{job}', [VideoGenerationController::class, 'status'])->whereNumber('job')->middleware('web.permission:videos.view')->name('ai-content.motion-studio.jobs.show');
        Route::get('ai-content/product-catalog', [AiContentController::class, 'productCatalog'])->name('ai-content.product-catalog');
        Route::get('ai-training/business-qa', [KnowledgeCommerceController::class, 'qa'])->name('ai-training.business-qa');
        Route::post('ai-training/business-qa', [KnowledgeCommerceController::class, 'saveQa'])->name('ai-training.business-qa.store');
        Route::put('ai-training/business-qa/{entry}', [KnowledgeCommerceController::class, 'saveQa'])->name('ai-training.business-qa.update');
        Route::post('ai-training/business-qa/suggest', [KnowledgeCommerceController::class, 'suggestQa'])->name('ai-training.business-qa.suggest');
        Route::delete('ai-training/business-qa/{entry}', [KnowledgeCommerceController::class, 'deleteQa'])->name('ai-training.business-qa.delete');
        Route::get('ai-content/catalog', [KnowledgeCommerceController::class, 'products'])->name('ai-content.catalog');
        Route::post('ai-content/catalog', [KnowledgeCommerceController::class, 'saveProduct'])->name('ai-content.catalog.store');
        Route::put('ai-content/catalog/{product}', [KnowledgeCommerceController::class, 'saveProduct'])->name('ai-content.catalog.update');
        Route::delete('ai-content/catalog/{product}', [KnowledgeCommerceController::class, 'deleteProduct'])->name('ai-content.catalog.delete');
        Route::get('ai-content/brand-ambassadors', [BrandAmbassadorMarketplaceController::class, 'index'])->name('ai-content.brand-ambassadors');
        Route::get('ai-content/brand-ambassadors/{ambassador}', [BrandAmbassadorMarketplaceController::class, 'show'])->name('ai-content.brand-ambassadors.show');
        Route::post('ai-content/brand-ambassadors/{ambassador}/purchase', [BrandAmbassadorMarketplaceController::class, 'purchase'])->name('ai-content.brand-ambassadors.purchase');
        Route::get('ai-content/generation-job-status', [AiContentController::class, 'jobStatus'])->name('ai-content.generation-job-status');

        // Meta Ads Module (124 - 137)
        Route::get('meta-ads/social-accounts', [MetaAdsController::class, 'socialAccounts'])->name('meta-ads.social-accounts');
        Route::get('meta-ads/connect-facebook-instagram', [MetaAdsController::class, 'connectSocial'])->name('meta-ads.connect-facebook-instagram');
        Route::get('meta-ads/ad-accounts', [MetaAdsController::class, 'adAccounts'])->name('meta-ads.ad-accounts');
        Route::get('meta-ads/campaign-list', [MetaAdsController::class, 'campaignList'])->name('meta-ads.campaign-list');
        Route::get('meta-ads/create-edit-campaign', [MetaCampaignWizardController::class, 'campaign'])->name('meta-ads.create-edit-campaign');
        Route::post('meta-ads/create-edit-campaign', [MetaCampaignWizardController::class, 'saveCampaign'])->name('meta-ads.wizard.campaign.store');
        Route::post('meta-ads/connect', [MetaCampaignWizardController::class, 'start'])->name('meta-ads.connect');
        Route::post('meta-ads/social-accounts/{account}/disconnect', [MetaCampaignWizardController::class, 'disconnect'])->name('meta-ads.disconnect');
        Route::get('meta-ads/campaigns/{campaign}/ad-set', [MetaCampaignWizardController::class, 'adSet'])->name('meta-ads.wizard.ad-set');
        Route::post('meta-ads/campaigns/{campaign}/ad-set', [MetaCampaignWizardController::class, 'saveAdSet'])->name('meta-ads.wizard.ad-set.store');
        Route::get('meta-ads/campaigns/{campaign}/creative', [MetaCampaignWizardController::class, 'creative'])->name('meta-ads.wizard.creative');
        Route::post('meta-ads/campaigns/{campaign}/creative', [MetaCampaignWizardController::class, 'saveCreative'])->name('meta-ads.wizard.creative.store');
        Route::get('meta-ads/campaigns/{campaign}/review', [MetaCampaignWizardController::class, 'review'])->name('meta-ads.wizard.review');
        Route::post('meta-ads/campaigns/{campaign}/publish', [MetaCampaignWizardController::class, 'publish'])->name('meta-ads.wizard.publish');
        Route::get('meta-ads/ad-sets', [MetaAdsController::class, 'adSets'])->name('meta-ads.ad-sets');
        Route::get('meta-ads/create-edit-ad-set', [MetaAdsController::class, 'createAdSet'])->name('meta-ads.create-edit-ad-set');
        Route::get('meta-ads/ads', [MetaAdsController::class, 'ads'])->name('meta-ads.ads');
        Route::get('meta-ads/create-edit-ad', [MetaAdsController::class, 'createAd'])->name('meta-ads.create-edit-ad');
        Route::get('meta-ads/ad-creatives', [MetaAdsController::class, 'adCreatives'])->name('meta-ads.ad-creatives');
        Route::get('meta-ads/lead-forms-mapping', [MetaAdsController::class, 'leadFormsMapping'])->name('meta-ads.lead-forms-mapping');
        Route::get('meta-ads/ad-lead-events', [MetaAdsController::class, 'adLeadEvents'])->name('meta-ads.ad-lead-events');
        Route::get('meta-ads/ads-insights-dashboard', [MetaAdsController::class, 'insightsDashboard'])->name('meta-ads.ads-insights-dashboard');
        Route::get('meta-ads/ad-sync-errors', [MetaAdsController::class, 'syncErrors'])->name('meta-ads.ad-sync-errors');

        // Billing & Credits (138 - 149)
        Route::get('billing-credits/current-plan', [BillingCreditsController::class, 'currentPlan'])->name('billing-credits.current-plan');
        Route::get('billing-credits/plan-comparison', [BillingCreditsController::class, 'planComparison'])->name('billing-credits.plan-comparison');
        Route::match(['get', 'post'], 'billing-credits/package-checkout', [BillingCreditsController::class, 'reviewPackage'])->name('billing-credits.package-checkout');
        Route::get('billing-credits/subscription-details', [BillingCreditsController::class, 'subscriptionDetails'])->name('billing-credits.subscription-details');
        Route::get('billing-credits/upgrade-downgrade', [BillingCreditsController::class, 'upgradeDowngrade'])->name('billing-credits.upgrade-downgrade');
        Route::post('billing-credits/subscription-change', [BillingCreditsController::class, 'requestPlanChange'])->name('billing-credits.subscription-change');
        Route::get('billing-credits/orders/{order}/upi-qr', [BillingCreditsController::class, 'upiQr'])->name('billing-credits.upi-qr');
        Route::get('billing-credits/credit-wallet', [BillingCreditsController::class, 'creditWallet'])->name('billing-credits.credit-wallet');
        Route::get('billing-credits/credit-transactions', [BillingCreditsController::class, 'creditTransactions'])->name('billing-credits.credit-transactions');
        Route::get('billing-credits/buy-credit-pack', [BillingCreditsController::class, 'buyCreditPack'])->name('billing-credits.buy-credit-pack');
        Route::post('billing-credits/buy-credit-pack', [BillingCreditsController::class, 'purchaseCreditPack'])->name('billing-credits.buy-credit-pack.store');
        Route::post('billing-credits/top-up', [BillingCreditsController::class, 'topUp'])->name('billing-credits.top-up');
        Route::post('billing-credits/add-ons', [BillingCreditsController::class, 'purchaseAddOns'])->name('billing-credits.add-ons');
        Route::post('billing-credits/add-ons/remove', [BillingCreditsController::class, 'removeAddOns'])->name('billing-credits.add-ons.remove');
        Route::post('billing-credits/cancel', [BillingCreditsController::class, 'cancelPlan'])->name('billing-credits.cancel');
        Route::post('billing-credits/resume', [BillingCreditsController::class, 'resumePlan'])->name('billing-credits.resume');
        Route::post('billing-credits/request-quote', [BillingCreditsController::class, 'requestQuote'])->name('billing-credits.request-quote');
        Route::get('billing-credits/orders', [BillingCreditsController::class, 'orders'])->name('billing-credits.orders');
        Route::get('billing-credits/payments', [BillingCreditsController::class, 'payments'])->name('billing-credits.payments');
        Route::get('billing-credits/invoices', [BillingCreditsController::class, 'invoices'])->name('billing-credits.invoices');
        Route::get('billing-credits/invoices/{invoice}/download', [BillingCreditsController::class, 'downloadInvoice'])->name('billing-credits.invoices.download');
        Route::get('billing-credits/coupons', [BillingCreditsController::class, 'coupons'])->name('billing-credits.coupons');
        Route::get('billing-credits/billing-details', [BillingCreditsController::class, 'billingDetails'])->name('billing-credits.billing-details');

        // Integrations & System (150 - 162)
        Route::get('integrations-system/integration-connections', [IntegrationsSystemController::class, 'connections'])->name('integrations-system.integration-connections');
        Route::get('integrations-system/connect-integration', [IntegrationsSystemController::class, 'connect'])->name('integrations-system.connect-integration');
        // Lead capture: the owner or an admin turns on the secret lead address, gets a new one, or turns it off.
        Route::post('integrations-system/lead-capture', [IntegrationsSystemController::class, 'enableLeadCapture'])->name('integrations-system.lead-capture.enable');
        Route::post('integrations-system/lead-capture/new-link', [IntegrationsSystemController::class, 'regenerateLeadCapture'])->name('integrations-system.lead-capture.regenerate');
        Route::delete('integrations-system/lead-capture', [IntegrationsSystemController::class, 'disableLeadCapture'])->name('integrations-system.lead-capture.disable');
        Route::get('integrations-system/outgoing-webhooks', [IntegrationsSystemController::class, 'outgoingWebhooks'])->name('integrations-system.outgoing-webhooks');
        Route::get('integrations-system/webhook-deliveries', [IntegrationsSystemController::class, 'webhookDeliveries'])->name('integrations-system.webhook-deliveries');
        Route::get('integrations-system/scheduled-jobs', [IntegrationsSystemController::class, 'scheduledJobs'])->name('integrations-system.scheduled-jobs');
        Route::post('integrations-system/scheduled-jobs/{job}/cancel', [IntegrationsSystemController::class, 'cancelScheduledJob'])->whereNumber('job')->name('integrations-system.scheduled-jobs.cancel');
        Route::get('integrations-system/notifications', [IntegrationsSystemController::class, 'notifications'])->name('integrations-system.notifications');
        Route::post('integrations-system/notifications/read-all', [IntegrationsSystemController::class, 'readAllNotifications'])->name('integrations-system.notifications.read-all');
        Route::post('integrations-system/notifications/{notification}/read', [IntegrationsSystemController::class, 'readNotification'])->name('integrations-system.notifications.read');
        Route::get('integrations-system/notifications/{notification}/open', [IntegrationsSystemController::class, 'openNotification'])->name('integrations-system.notifications.open');
        Route::post('integrations-system/notification-preferences', [IntegrationsSystemController::class, 'updateNotificationPreferences'])->name('integrations-system.notification-preferences.update');
        Route::get('integrations-system/support-tickets', [IntegrationsSystemController::class, 'supportTickets'])->name('integrations-system.support-tickets');
        Route::get('integrations-system/create-support-ticket', [IntegrationsSystemController::class, 'createSupportTicket'])->name('integrations-system.create-support-ticket');
        Route::post('integrations-system/create-support-ticket', [IntegrationsSystemController::class, 'storeSupportTicket'])->name('integrations-system.support-tickets.store');
        Route::get('integrations-system/ticket-conversation/{id}', [IntegrationsSystemController::class, 'ticketConversation'])->name('integrations-system.ticket-conversation');
        Route::post('integrations-system/ticket-conversation/{id}', [IntegrationsSystemController::class, 'replyTicket'])->name('integrations-system.ticket-conversation.reply');
        Route::get('integrations-system/support-attachments/{attachment}/download', [IntegrationsSystemController::class, 'downloadAttachment'])->name('integrations-system.support-attachments.download');
        Route::get('integrations-system/product-training', [IntegrationsSystemController::class, 'productTraining'])->name('integrations-system.product-training');
        Route::post('integrations-system/product-training', [IntegrationsSystemController::class, 'bookProductTraining'])->name('integrations-system.product-training.store');
        Route::get('integrations-system/audit-logs', [IntegrationsSystemController::class, 'auditLogs'])->name('integrations-system.audit-logs');
        Route::get('integrations-system/activity-log', [IntegrationsSystemController::class, 'activityLog'])->name('integrations-system.activity-log');
    });
});

// ==========================================
// business.context only reads the person's businesses for the header (it never blocks), so these pages show the
// same business and branch menus as every other page, also for someone without a business.
Route::prefix('admin')->name('admin.')->middleware(['auth', 'web.session', 'business.context'])->group(function (): void {
    Route::post('authentication/logout', [AuthenticationController::class, 'logout'])->name('authentication.logout');
    Route::get('integrations-system/data-exports', [IntegrationsSystemController::class, 'dataExports'])->name('integrations-system.data-exports');
    Route::post('integrations-system/data-exports', [IntegrationsSystemController::class, 'requestDataExport'])->middleware('throttle:10,1,data-export-request')->name('integrations-system.data-exports.store');
    Route::get('integrations-system/data-exports/{export}/download', [IntegrationsSystemController::class, 'downloadDataExport'])->middleware('throttle:30,1,data-export-download')->name('integrations-system.data-exports.download');
    Route::get('integrations-system/account-deletion-request', [IntegrationsSystemController::class, 'accountDeletionRequest'])->name('integrations-system.account-deletion-request');
    Route::post('integrations-system/account-deletion-request/send-otp', [IntegrationsSystemController::class, 'sendAccountDeletionOtp'])->middleware('throttle:5,1,account-deletion-otp')->name('integrations-system.account-deletion-request.send-otp');
    Route::post('integrations-system/account-deletion-request', [IntegrationsSystemController::class, 'scheduleAccountDeletion'])->middleware('throttle:10,1,account-deletion-confirm')->name('integrations-system.account-deletion-request.store');
    Route::post('integrations-system/account-deletion-request/{deletion}/cancel', [IntegrationsSystemController::class, 'cancelAccountDeletion'])->middleware('throttle:10,1,account-deletion-cancel')->name('integrations-system.account-deletion-request.cancel');
    Route::get('integrations-system/privacy-data-controls', [IntegrationsSystemController::class, 'privacyDataControls'])->name('integrations-system.privacy-data-controls');
});

// PLATFORM SUPER ADMIN ROUTE GROUP (/super-admin)
// ==========================================
Route::prefix('super-admin')->name('super-admin.')->middleware(['super-admin', 'web.session'])->group(function () {

    // Platform Access (163 - 166)
    Route::get('platform-access/super-admin-login', fn () => redirect()->route('platform-admin.dashboard'))->name('platform-access.super-admin-login');
    Route::get('platform-access/super-admin-otp-mfa', fn () => redirect()->route('platform-admin.security.two-factor'))->name('platform-access.super-admin-otp-mfa');
    Route::get('platform-access/admin-sessions', [PlatformAccessController::class, 'sessions'])->name('platform-access.admin-sessions');
    Route::get('platform-access/admin-profile-security', fn () => redirect()->route('platform-admin.security.two-factor'))->name('platform-access.admin-profile-security');

    // Platform Dashboard (167 - 172)
    Route::get('platform-dashboard/platform-overview-dashboard', [PlatformDashboardController::class, 'overview'])->name('platform-dashboard.platform-overview-dashboard');
    Route::get('platform-dashboard/revenue-subscription-dashboard', fn () => redirect()->route('platform-admin.orders.index'))->name('platform-dashboard.revenue-subscription-dashboard');
    Route::get('platform-dashboard/usage-credit-dashboard', fn () => redirect()->route('platform-admin.credits'))->name('platform-dashboard.usage-credit-dashboard');
    Route::get('platform-dashboard/ai-cost-dashboard', fn () => redirect()->route('platform-admin.ai'))->name('platform-dashboard.ai-cost-dashboard');
    Route::get('platform-dashboard/whatsapp-health-dashboard', fn () => redirect()->route('super-admin.whatsapp-meta-ops.provider-health'))->name('platform-dashboard.whatsapp-health-dashboard');
    Route::get('platform-dashboard/growth-conversion-analytics', fn () => redirect()->route('platform-admin.reports.index'))->name('platform-dashboard.growth-conversion-analytics');

    // Business Management (173 - 182)
    Route::get('business-management/business-list', fn () => redirect()->route('platform-admin.businesses.index'))->name('business-management.business-list');
    Route::get('business-management/business-details/{id}', [BusinessManagementController::class, 'businessDetails'])->name('business-management.business-details');
    Route::get('business-management/approve-suspend-business', [BusinessManagementController::class, 'approveSuspend'])->name('business-management.approve-suspend-business');
    Route::get('business-management/business-users-memberships/{id}', [BusinessManagementController::class, 'businessDetails'])->name('business-management.business-users-memberships');
    Route::get('business-management/business-branches/{id}', [BusinessManagementController::class, 'businessDetails'])->name('business-management.business-branches');
    Route::get('business-management/business-usage/{id}', [BusinessManagementController::class, 'businessDetails'])->name('business-management.business-usage');
    Route::get('business-management/business-subscription-override/{id}', fn (string $id) => redirect()->route('super-admin.plans-revenue.subscriptions', ['business' => $id]))->name('business-management.business-subscription-override');
    Route::get('business-management/business-credits-adjustment/{id}', [BusinessManagementController::class, 'businessDetails'])->name('business-management.business-credits-adjustment');
    Route::get('business-management/business-data-export/{id}', [BusinessManagementController::class, 'dataExport'])->name('business-management.business-data-export');
    Route::get('business-management/business-deletion-anonymization/{id}', [BusinessManagementController::class, 'deletionAnonymization'])->name('business-management.business-deletion-anonymization');

    // User & Access (183 - 192)
    Route::get('user-access/platform-user-list', fn () => redirect()->route('platform-admin.users.index'))->name('user-access.platform-user-list');
    Route::get('user-access/user-details/{id}', fn (string $id) => redirect()->route('platform-admin.users.show', ['user' => $id]))->name('user-access.user-details');
    Route::get('user-access/verify-suspend-user/{id}', fn (string $id) => redirect()->route('platform-admin.users.show', ['user' => $id]))->name('user-access.verify-suspend-user');
    Route::get('user-access/user-businesses/{id}', fn (string $id) => redirect()->route('platform-admin.users.show', ['user' => $id]))->name('user-access.user-businesses');
    Route::get('user-access/user-sessions-devices/{id}', [UserAccessController::class, 'userSessionsDevices'])->name('user-access.user-sessions-devices');
    Route::get('user-access/global-roles-permissions', fn () => redirect()->route('platform-admin.roles.index'))->name('user-access.global-roles-permissions');
    Route::get('user-access/platform-admin-accounts', [UserAccessController::class, 'adminAccounts'])->name('user-access.platform-admin-accounts');
    Route::get('user-access/admin-permission-assignment', fn () => redirect()->route('platform-admin.roles.index'))->name('user-access.admin-permission-assignment');
    Route::get('user-access/referral-codes', [UserAccessController::class, 'referralCodes'])->name('user-access.referral-codes');
    Route::get('user-access/referral-usage', [UserAccessController::class, 'referralUsage'])->name('user-access.referral-usage');

    // Masters (193 - 204)
    Route::get('masters/languages', [MastersController::class, 'languages'])->name('masters.languages');
    Route::get('masters/countries', [MastersController::class, 'countries'])->name('masters.countries');
    Route::get('masters/states', [MastersController::class, 'states'])->name('masters.states');
    Route::get('masters/cities', [MastersController::class, 'cities'])->name('masters.cities');
    Route::get('masters/business-categories', [MastersController::class, 'businessCategories'])->name('masters.business-categories');
    Route::get('masters/customer-sources', [MastersController::class, 'customerSources'])->name('masters.customer-sources');
    Route::get('masters/dhanode-tools', [MastersController::class, 'dhanodeTools'])->name('masters.dhanode-tools');
    Route::get('masters/acquisition-sources', [MastersController::class, 'acquisitionSources'])->name('masters.acquisition-sources');
    Route::get('masters/company-roles', [MastersController::class, 'companyRoles'])->name('masters.company-roles');
    Route::get('masters/lead-sources', [MastersController::class, 'leadSources'])->name('masters.lead-sources');
    Route::get('masters/lead-statuses', [MastersController::class, 'leadStatuses'])->name('masters.lead-statuses');
    Route::get('masters/lead-lost-reasons', [MastersController::class, 'leadLostReasons'])->name('masters.lead-lost-reasons');

    // Plans & Revenue (205 - 216)
    Route::get('plans-revenue/plans', fn () => redirect()->route('platform-admin.plans.index'))->name('plans-revenue.plans');
    Route::get('plans-revenue/plan-features', fn () => redirect()->route('platform-admin.plans.index'))->name('plans-revenue.plan-features');
    Route::get('plans-revenue/features-master', [PlansRevenueController::class, 'featuresMaster'])->name('plans-revenue.features-master');
    Route::get('plans-revenue/subscriptions', [PlansRevenueController::class, 'subscriptions'])->name('plans-revenue.subscriptions');
    Route::get('plans-revenue/subscription-changes', [PlansRevenueController::class, 'subscriptionChanges'])->name('plans-revenue.subscription-changes');
    Route::get('plans-revenue/orders', fn () => redirect()->route('platform-admin.orders.index'))->name('plans-revenue.orders');
    Route::get('plans-revenue/payments', [PlansRevenueController::class, 'payments'])->name('plans-revenue.payments');
    Route::view('plans-revenue/payment-gateway-health', 'super-admin.plans-revenue.payment-gateway-health')->name('plans-revenue.payment-gateway-health');
    Route::get('plans-revenue/invoices', fn () => redirect()->route('platform-admin.invoices.index'))->name('plans-revenue.invoices');
    Route::get('plans-revenue/coupons', [PlansRevenueController::class, 'coupons'])->name('plans-revenue.coupons');
    Route::post('plans-revenue/coupons', [PlansRevenueController::class, 'storeCoupon'])->name('plans-revenue.coupons.store');
    Route::patch('plans-revenue/coupons/{coupon}/toggle', [PlansRevenueController::class, 'toggleCoupon'])->name('plans-revenue.coupons.toggle');
    Route::get('plans-revenue/coupon-usage', [PlansRevenueController::class, 'couponUsage'])->name('plans-revenue.coupon-usage');
    Route::get('plans-revenue/revenue-reports', fn () => redirect()->route('platform-admin.orders.index'))->name('plans-revenue.revenue-reports');
    Route::get('plans-revenue/failed-payment-monitor', [PlansRevenueController::class, 'failedPaymentMonitor'])->name('plans-revenue.failed-payment-monitor');

    // Credits (217 - 222)
    Route::get('credits/credit-wallets', fn () => redirect()->route('platform-admin.credits'))->name('credits.credit-wallets');
    Route::get('credits/credit-ledger', [CreditsController::class, 'ledger'])->name('credits.credit-ledger');
    Route::get('credits/credit-reservations', [CreditsController::class, 'reservations'])->name('credits.credit-reservations');
    Route::get('credits/credit-rate-cards', [CreditsController::class, 'rateCards'])->name('credits.credit-rate-cards');
    Route::get('credits/manual-credit-adjustment', fn () => redirect()->route('platform-admin.credits'))->name('credits.manual-credit-adjustment');
    Route::get('credits/credit-expiry-liability-report', fn () => redirect()->route('platform-admin.credits'))->name('credits.credit-expiry-liability-report');

    // AI Platform (223 - 232)
    Route::get('ai-platform/ai-providers', [AiPlatformController::class, 'providers'])->name('ai-platform.ai-providers');
    Route::get('ai-platform/ai-models', [AiPlatformController::class, 'models'])->name('ai-platform.ai-models');
    Route::get('ai-platform/provider-credentials', [AiPlatformController::class, 'credentials'])->name('ai-platform.provider-credentials');
    Route::get('ai-platform/business-ai-configurations', [AiPlatformController::class, 'businessAiConfigs'])->name('ai-platform.business-ai-configurations');
    Route::get('ai-platform/global-training-categories', [AiPlatformController::class, 'globalCategories'])->name('ai-platform.global-training-categories');
    Route::get('ai-platform/global-training-questions', [AiPlatformController::class, 'globalQuestions'])->name('ai-platform.global-training-questions');
    Route::get('ai-platform/ai-generations-monitor', fn () => redirect()->route('platform-admin.ai'))->name('ai-platform.ai-generations-monitor');
    Route::get('ai-platform/ai-content-inspection-redacted', fn () => redirect()->route('platform-admin.ai-requests.index'))->name('ai-platform.ai-content-inspection-redacted');
    Route::get('ai-platform/ai-lead-analysis-monitor', [AiPlatformController::class, 'leadAnalysisMonitor'])->name('ai-platform.ai-lead-analysis-monitor');
    Route::get('ai-platform/ai-failures-cost-report', fn () => redirect()->route('platform-admin.ai', ['status' => 'failed']))->name('ai-platform.ai-failures-cost-report');

    // WhatsApp & Meta Ops (233 - 242)
    Route::get('whatsapp-meta-ops/whatsapp-accounts-monitor', [WhatsappMetaOpsController::class, 'accountsMonitor'])->name('whatsapp-meta-ops.whatsapp-accounts-monitor');
    Route::get('whatsapp-meta-ops/whatsapp-message-volume', [WhatsappMetaOpsController::class, 'messageVolume'])->name('whatsapp-meta-ops.whatsapp-message-volume');
    Route::get('whatsapp-meta-ops/webhook-event-failures', [WhatsappMetaOpsController::class, 'webhookFailures'])->name('whatsapp-meta-ops.webhook-event-failures');
    Route::get('whatsapp-meta-ops/template-monitor', [WhatsappMetaOpsController::class, 'templateMonitor'])->name('whatsapp-meta-ops.template-monitor');
    Route::get('whatsapp-meta-ops/automation-monitor', [WhatsappMetaOpsController::class, 'automationMonitor'])->name('whatsapp-meta-ops.automation-monitor');
    Route::get('whatsapp-meta-ops/social-accounts-monitor', [WhatsappMetaOpsController::class, 'socialAccountsMonitor'])->name('whatsapp-meta-ops.social-accounts-monitor');
    Route::get('whatsapp-meta-ops/ad-accounts-monitor', [WhatsappMetaOpsController::class, 'adAccountsMonitor'])->name('whatsapp-meta-ops.ad-accounts-monitor');
    Route::get('whatsapp-meta-ops/campaign-sync-monitor', [WhatsappMetaOpsController::class, 'campaignSyncMonitor'])->name('whatsapp-meta-ops.campaign-sync-monitor');
    Route::get('whatsapp-meta-ops/ad-lead-event-failures', [WhatsappMetaOpsController::class, 'adLeadEventFailures'])->name('whatsapp-meta-ops.ad-lead-event-failures');
    Route::get('whatsapp-meta-ops/provider-health', [WhatsappMetaOpsController::class, 'providerHealth'])->name('whatsapp-meta-ops.provider-health');

    // Operations & Support (243 - 254)
    Route::get('operations-support/demo-requests', [OperationsSupportController::class, 'demoRequests'])->name('operations-support.demo-requests');
    Route::get('operations-support/contact-messages', [OperationsSupportController::class, 'contactMessages'])->name('operations-support.contact-messages');
    Route::get('operations-support/support-ticket-queue', [OperationsSupportController::class, 'ticketQueue'])->name('operations-support.support-ticket-queue');
    Route::get('operations-support/ticket-details-internal-notes/{id}', [OperationsSupportController::class, 'ticketDetails'])->name('operations-support.ticket-details-internal-notes');
    Route::post('operations-support/support-tickets/{id}/messages', [OperationsSupportController::class, 'writeToTicket'])->name('operations-support.support-tickets.write');
    Route::post('operations-support/support-tickets/{id}/status', [OperationsSupportController::class, 'changeTicketStatus'])->name('operations-support.support-tickets.status');
    Route::get('operations-support/support-attachments/{attachment}/download', [OperationsSupportController::class, 'downloadTicketFile'])->whereNumber('attachment')->name('operations-support.support-attachments.download');
    Route::get('operations-support/support-categories-sla-view', fn () => redirect()->route('super-admin.operations-support.support-ticket-queue'))->name('operations-support.support-categories-sla-view');
    Route::get('operations-support/scheduled-jobs-monitor', [OperationsSupportController::class, 'scheduledJobsMonitor'])->name('operations-support.scheduled-jobs-monitor');
    Route::get('operations-support/data-export-monitor', [OperationsSupportController::class, 'dataExportMonitor'])->name('operations-support.data-export-monitor');
    Route::get('operations-support/integration-connections-monitor', [OperationsSupportController::class, 'integrationConnectionsMonitor'])->name('operations-support.integration-connections-monitor');
    Route::get('operations-support/linkedin-monitor', [OperationsSupportController::class, 'linkedinMonitor'])->name('operations-support.linkedin-monitor');
    Route::get('operations-support/social-monitor', [OperationsSupportController::class, 'socialMonitor'])->name('operations-support.social-monitor');
    Route::get('operations-support/outgoing-webhook-failures', [OperationsSupportController::class, 'outgoingWebhookFailures'])->name('operations-support.outgoing-webhook-failures');
    Route::get('operations-support/audit-log-explorer', fn () => redirect()->route('platform-admin.audit'))->name('operations-support.audit-log-explorer');
    Route::get('operations-support/security-events-suspicious-sessions', fn () => redirect()->route('platform-admin.authentication-security.index'))->name('operations-support.security-events-suspicious-sessions');
    Route::get('operations-support/account-deletion-queue', [OperationsSupportController::class, 'deletionQueue'])->name('operations-support.account-deletion-queue');
    Route::get('operations-support/system-health-queue-dashboard', fn () => redirect()->route('platform-admin.health'))->name('operations-support.system-health-queue-dashboard');
});
