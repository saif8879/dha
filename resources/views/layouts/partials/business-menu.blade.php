{{-- The desktop sidebar and the mobile menu both use this list, so they always show the same items. --}}
@php($menuAllows = fn (string $permission) => app(\App\Services\Auth\RbacService::class)->allows($webPermissionCodes ?? [], $permission))
@inject('featureReady', 'App\Services\Platform\FeatureReadiness')
<div class="nav-section">Main</div>
<a href="/admin/dashboard/owner-dashboard"
    class="nav-link {{ request()->is('admin/dashboard*') ? 'active' : '' }}">
    <i class="bi bi-grid-1x2"></i> Dashboard
</a>

<div class="nav-section">Core Apps</div>
<a href="/admin/leads/lead-list" class="nav-link {{ request()->is('admin/leads*') ? 'active' : '' }}">
    <i class="bi bi-funnel"></i> Leads CRM
</a>
@if($menuAllows('analytics.view'))
<a href="{{ route('admin.business-reports.index') }}" class="nav-link {{ request()->is('admin/business-reports*') ? 'active' : '' }}">
    <i class="bi bi-bar-chart-line"></i> Reports
</a>
@endif
<a href="/admin/customers/customer-list"
    class="nav-link {{ request()->is('admin/customers*') ? 'active' : '' }}">
    <i class="bi bi-people"></i> Customers
</a>
<a href="/admin/whatsapp/whatsapp-inbox"
    class="nav-link {{ request()->is('admin/whatsapp/whatsapp-inbox') ? 'active' : '' }}">
    <i class="bi bi-whatsapp"></i> WhatsApp Inbox
</a>
<a href="/admin/whatsapp/whatsapp-accounts"
    class="nav-link {{ request()->is('admin/whatsapp/whatsapp-accounts') ? 'active' : '' }}">
    <i class="bi bi-phone"></i> WhatsApp Accounts
</a>
<a href="{{ route('admin.whatsapp.msgking') }}"
    class="nav-link {{ request()->is('admin/whatsapp/msgking*') ? 'active' : '' }}">
    <i class="bi bi-megaphone"></i> Bulk WhatsApp
</a>
<a href="/admin/whatsapp/connect-whatsapp-account"
    class="nav-link {{ request()->is('admin/whatsapp/connect-whatsapp-account') ? 'active' : '' }}">
    <i class="bi bi-qr-code-scan"></i> Connect WhatsApp
</a>
<a href="/admin/ai-training/training-session" class="nav-link {{ request()->is('admin/ai-training/training-session') ? 'active' : '' }}"><i class="bi bi-robot"></i> AI Training</a>
<a href="/admin/ai-training/business-qa" class="nav-link {{ request()->is('admin/ai-training/business-qa') ? 'active' : '' }}"><i class="bi bi-chat-square-text"></i> Business Q&amp;A</a>
<a href="/admin/ai-training/ai-provider-settings" class="nav-link {{ request()->is('admin/ai-training/ai-provider-settings') ? 'active' : '' }}"><i class="bi bi-cpu"></i> AI Model Setup</a>
<a href="/admin/ai-content/product-catalog" class="nav-link {{ request()->is('admin/ai-content/product-catalog') ? 'active' : '' }}"><i class="bi bi-box-seam"></i> Product Catalog</a>
<a href="/admin/ai-content/brand-ambassadors" class="nav-link {{ request()->is('admin/ai-content/brand-ambassadors') ? 'active' : '' }}"><i class="bi bi-person-bounding-box"></i> Brand Ambassadors</a>
<a href="/admin/ai-content/image-generation" class="nav-link {{ request()->is('admin/ai-content/image-generation') ? 'active' : '' }}"><i class="bi bi-image"></i> AI Image Generator</a>
<a href="/admin/ai-content/video-generation" class="nav-link {{ request()->is('admin/ai-content/video-generation') ? 'active' : '' }}"><i class="bi bi-camera-video"></i> AI Video Generator @unless($featureReady->video())<span class="badge bg-secondary ms-auto">Coming soon</span>@endunless</a>
<a href="/admin/ai-content/motion-studio" class="nav-link {{ request()->is('admin/ai-content/motion-studio') ? 'active' : '' }}"><i class="bi bi-film"></i> AI Motion Studio @unless($featureReady->video())<span class="badge bg-secondary ms-auto">Coming soon</span>@endunless</a>
<a href="/admin/ai-content/generated-assets" class="nav-link {{ request()->is('admin/ai-content/generated-assets') ? 'active' : '' }}"><i class="bi bi-collection"></i> AI Library</a>
<a href="/admin/ai-content/content-projects" class="nav-link {{ request()->is('admin/ai-content/content-projects') ? 'active' : '' }}"><i class="bi bi-magic"></i> AI Content Studio</a>
<a href="/admin/meta-ads/campaign-list"
    class="nav-link {{ request()->is('admin/meta-ads*') ? 'active' : '' }}">
    <i class="bi bi-meta"></i> Meta Ads
</a>
@if($menuAllows('linkedin.view'))
<a href="{{ route('admin.linkedin') }}" class="nav-link {{ request()->routeIs('admin.linkedin') ? 'active' : '' }}">
    <i class="bi bi-linkedin"></i> LinkedIn Automation @unless(\App\Services\LinkedIn\LinkedInOAuthService::configured())<span class="badge bg-secondary ms-auto">Setup required</span>@endunless
</a>
@endif

<div class="nav-section">Management</div>
@if($menuAllows('voice.view'))
    <a href="{{ route('admin.voice-calling') }}" class="nav-link {{ request()->routeIs('admin.voice-calling') ? 'active' : '' }}"><i class="bi bi-telephone-outbound"></i> Voice Calling @unless($featureReady->voice())<span class="badge bg-secondary ms-auto">Coming soon</span>@endunless</a>
@endif
<a href="/admin/business-setup/business-profile"
    class="nav-link {{ request()->is('admin/business-setup*') ? 'active' : '' }}">
    <i class="bi bi-building"></i> Business Profile
</a>
<a href="/admin/branches/branch-list"
    class="nav-link {{ request()->is('admin/branches*') ? 'active' : '' }}">
    <i class="bi bi-diagram-3"></i> Branches
</a>
<a href="/admin/team-access/employee-list"
    class="nav-link {{ request()->is('admin/team-access*') ? 'active' : '' }}">
    <i class="bi bi-shield-lock"></i> Team & Access
</a>
@if($menuAllows('billing.view'))
<a href="{{ route('admin.billing-credits.credit-wallet') }}" class="nav-link {{ request()->is('admin/billing-credits/credit-*') ? 'active' : '' }}">
    <i class="bi bi-wallet2"></i> Credit Wallet
</a>
@endif
<a href="/admin/billing-credits/current-plan"
    class="nav-link {{ request()->is('admin/billing-credits*') && !request()->is('admin/billing-credits/credit-*') ? 'active' : '' }}">
    <i class="bi bi-credit-card"></i> Billing & Plans
</a>
<a href="/admin/integrations-system/integration-connections"
    class="nav-link {{ request()->is('admin/integrations-system*') ? 'active' : '' }}">
    <i class="bi bi-gear"></i> System Settings
</a>
