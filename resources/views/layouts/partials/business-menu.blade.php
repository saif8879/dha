{{-- The desktop sidebar and the mobile menu both use this list, so they always show the same items. --}}
@php($menuAllows = fn (string $permission) => app(\App\Services\Auth\RbacService::class)->allows($webPermissionCodes ?? [], $permission))
@inject('featureReady', 'App\Services\Platform\FeatureReadiness')
<div class="nav-section"><span>Main</span></div>
<x-workspace.nav-item href="/admin/dashboard/owner-dashboard" icon="layout-grid" :active="request()->is('admin/dashboard*')">Dashboard</x-workspace.nav-item>

<div class="nav-section"><span>Core Apps</span></div>
<x-workspace.nav-item href="/admin/leads/lead-list" icon="filter" :active="request()->is('admin/leads*')">Leads CRM</x-workspace.nav-item>
@if($menuAllows('analytics.view'))
<x-workspace.nav-item :href="route('admin.business-reports.index')" icon="chart-column-increasing" :active="request()->is('admin/business-reports*')">Reports</x-workspace.nav-item>
@endif
<x-workspace.nav-item href="/admin/customers/customer-list" icon="users" :active="request()->is('admin/customers*')">Customers</x-workspace.nav-item>
<x-workspace.nav-item href="/admin/whatsapp/whatsapp-inbox" icon="whatsapp" :active="request()->is('admin/whatsapp/whatsapp-inbox')">WhatsApp Inbox</x-workspace.nav-item>
<x-workspace.nav-item href="/admin/whatsapp/whatsapp-accounts" icon="smartphone" :active="request()->is('admin/whatsapp/whatsapp-accounts')">WhatsApp Accounts</x-workspace.nav-item>
<x-workspace.nav-item :href="route('admin.whatsapp.msgking')" icon="megaphone" :active="request()->is('admin/whatsapp/msgking*')">Bulk WhatsApp</x-workspace.nav-item>
<x-workspace.nav-item href="/admin/whatsapp/connect-whatsapp-account" icon="qr-code" :active="request()->is('admin/whatsapp/connect-whatsapp-account')">Connect WhatsApp</x-workspace.nav-item>
<x-workspace.nav-item href="/admin/ai-training/training-session" icon="bot" :active="request()->is('admin/ai-training/training-session')">AI Training</x-workspace.nav-item>
<x-workspace.nav-item href="/admin/ai-training/business-qa" icon="message-square-text" :active="request()->is('admin/ai-training/business-qa')">Business Q&amp;A</x-workspace.nav-item>
<x-workspace.nav-item href="/admin/ai-training/ai-provider-settings" icon="cpu" :active="request()->is('admin/ai-training/ai-provider-settings')">AI Model Setup</x-workspace.nav-item>
<x-workspace.nav-item href="/admin/ai-content/product-catalog" icon="package" :active="request()->is('admin/ai-content/product-catalog')">Product Catalog</x-workspace.nav-item>

<div class="nav-section"><span>AI Studio &amp; Ads</span></div>
<x-workspace.nav-item href="/admin/ai-content/brand-ambassadors" icon="contact-round" :active="request()->is('admin/ai-content/brand-ambassadors')">Brand Ambassadors</x-workspace.nav-item>
<x-workspace.nav-item href="/admin/ai-content/image-generation" icon="image" :active="request()->is('admin/ai-content/image-generation')">AI Image Generator</x-workspace.nav-item>
<x-workspace.nav-item :soon="! $featureReady->video()" href="/admin/ai-content/video-generation" icon="video" :active="request()->is('admin/ai-content/video-generation')">AI Video Generator</x-workspace.nav-item>
<x-workspace.nav-item :soon="! $featureReady->video()" href="/admin/ai-content/motion-studio" icon="clapperboard" :active="request()->is('admin/ai-content/motion-studio')">AI Motion Studio</x-workspace.nav-item>
<x-workspace.nav-item href="/admin/ai-content/generated-assets" icon="library" :active="request()->is('admin/ai-content/generated-assets')">AI Library</x-workspace.nav-item>
<x-workspace.nav-item href="/admin/ai-content/content-projects" icon="wand-sparkles" :active="request()->is('admin/ai-content/content-projects')">AI Content Studio</x-workspace.nav-item>
<x-workspace.nav-item href="/admin/meta-ads/campaign-list" icon="meta" :active="request()->is('admin/meta-ads*')">Meta Ads</x-workspace.nav-item>
@if($menuAllows('videos.create'))
<x-workspace.nav-item :href="route('admin.youtube.index')" icon="youtube" :active="request()->routeIs('admin.youtube.*')">YouTube Publishing</x-workspace.nav-item>
@endif
@if($menuAllows('social.view'))
<x-workspace.nav-item :href="route('admin.social')" icon="share-2" :active="request()->routeIs('admin.social')">Social Media</x-workspace.nav-item>
<x-workspace.nav-item :badge="\App\Services\Social\SocialOAuthService::configured('instagram') ? null : 'Setup required'" :href="route('admin.instagram')" icon="instagram" :active="request()->routeIs('admin.instagram')">Instagram</x-workspace.nav-item>
<x-workspace.nav-item :badge="\App\Services\Social\SocialOAuthService::configured('threads') ? null : 'Setup required'" :href="route('admin.threads')" icon="threads" :active="request()->routeIs('admin.threads')">Threads</x-workspace.nav-item>
@endif
@if($menuAllows('linkedin.view'))
<x-workspace.nav-item :badge="\App\Services\LinkedIn\LinkedInOAuthService::configured() ? null : 'Setup required'" :href="route('admin.linkedin')" icon="linkedin" :active="request()->routeIs('admin.linkedin')">LinkedIn Automation</x-workspace.nav-item>
@endif

<div class="nav-section"><span>Management</span></div>
@if($menuAllows('voice.view'))
<x-workspace.nav-item :soon="! $featureReady->voice()" :href="route('admin.voice-calling')" icon="phone-outgoing" :active="request()->routeIs('admin.voice-calling')">Voice Calling</x-workspace.nav-item>
@endif
<x-workspace.nav-item href="/admin/business-setup/business-profile" icon="building-2" :active="request()->is('admin/business-setup*')">Business Profile</x-workspace.nav-item>
<x-workspace.nav-item href="/admin/branches/branch-list" icon="network" :active="request()->is('admin/branches*')">Branches</x-workspace.nav-item>
<x-workspace.nav-item href="/admin/team-access/employee-list" icon="shield-check" :active="request()->is('admin/team-access*')">Team &amp; Access</x-workspace.nav-item>
@if($menuAllows('billing.view'))
<x-workspace.nav-item :href="route('admin.billing-credits.credit-wallet')" icon="wallet" :active="request()->is('admin/billing-credits/credit-*')">Credit Wallet</x-workspace.nav-item>
@endif
<x-workspace.nav-item href="/admin/billing-credits/current-plan" icon="credit-card" :active="request()->is('admin/billing-credits*') && ! request()->is('admin/billing-credits/credit-*')">Billing &amp; Plans</x-workspace.nav-item>
<x-workspace.nav-item href="/admin/integrations-system/integration-connections" icon="settings" :active="request()->is('admin/integrations-system*')">System Settings</x-workspace.nav-item>
