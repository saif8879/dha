<!DOCTYPE html>
@php($uiPreferences=auth()->check() && \Illuminate\Support\Facades\Schema::hasTable('user_ui_preferences') ? \Illuminate\Support\Facades\DB::table('user_ui_preferences')->where('user_id',auth()->id())->first() : null)
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="{{ ($uiPreferences->theme ?? 'light') === 'system' ? 'auto' : ($uiPreferences->theme ?? 'light') }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Dhanode AI - Business Admin' }}</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('admin/assets/images/fav.png') }}">
    <link rel="shortcut icon" href="{{ asset('admin/assets/images/fav.png') }}">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>


    <!-- Bootstrap 5.3 CSS -->
    <link href="{{ asset('admin/assets/vendor/bootstrap.min.css') }}" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="{{ asset('admin/assets/vendor/bootstrap-icons.min.css') }}">

    <!-- Alpine.js -->
    <script defer src="{{ asset('admin/assets/vendor/alpine.min.js') }}"></script>

    <style>
        :root {
            --dn-navy: #082B54;
            --dn-navy-hover: #062040;
            --dn-emerald: #08A873;
            --dn-teal: #0E8E8C;
            --dn-bg: #F4F6F9;
            --dn-surface: #FFFFFF;
            --dn-border: #E2E8F0;
            --dn-text-main: #1E293B;
            --dn-text-muted: #64748B;
        }

        body {
            font-family: 'Outfit', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: var(--dn-bg);
            color: var(--dn-text-main);
            min-height: 100vh;
        }

        body.layout-compact .card-custom { padding: .75rem !important; }
        body.layout-compact .table > :not(caption) > * > * { padding: .45rem .55rem; }
        body.layout-collapsed .sidebar { width: 76px; }
        body.layout-collapsed .main-wrapper { margin-left: 76px; }
        body.layout-collapsed .sidebar .brand { padding: 0 .65rem; }
        body.layout-collapsed .sidebar .brand img { width: 52px !important; object-fit: cover !important; object-position: left; }
        body.layout-collapsed .sidebar .nav-link { white-space: nowrap; overflow: hidden; }
        body.layout-collapsed .sidebar .nav-section { font-size: 0; padding-left: 1rem; }
        [data-bs-theme="dark"] { --dn-bg:#111827; --dn-surface:#1f2937; --dn-border:#374151; --dn-text-main:#f3f4f6; --dn-text-muted:#9ca3af; }

        .bg-navy {
            background-color: var(--dn-navy) !important;
        }

        .text-navy {
            color: var(--dn-navy) !important;
        }

        .bg-emerald {
            background-color: var(--dn-emerald) !important;
        }

        .text-emerald {
            color: var(--dn-emerald) !important;
        }

        .bg-teal {
            background-color: var(--dn-teal) !important;
        }

        .text-teal {
            color: var(--dn-teal) !important;
        }

        .btn-navy {
            background-color: var(--dn-navy);
            color: #fff;
            border: none;
        }

        .btn-navy:hover {
            background-color: var(--dn-navy-hover);
            color: #fff;
        }

        .btn-emerald {
            background-color: var(--dn-emerald);
            color: #fff;
            border: none;
        }

        .btn-emerald:hover {
            background-color: #068A5E;
            color: #fff;
        }

        /* Sidebar Styling */
        .sidebar {
            width: 248px;
            background-color: var(--dn-navy);
            height: 100vh;
            max-height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1040;
            display: flex;
            flex-direction: column;
            transition: all 0.3s ease;
        }

        .sidebar .brand {
            height: 64px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            padding: 0 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sidebar-menu {
            flex: 1;
            overflow-y: auto;
            overflow-x: hidden;
            scrollbar-width: thin;
            scrollbar-color: rgba(255, 255, 255, 0.2) transparent;
        }

        .sidebar-menu::-webkit-scrollbar {
            width: 4px;
        }

        .sidebar-menu::-webkit-scrollbar-track {
            background: transparent;
        }

        .sidebar-menu::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.2);
            border-radius: 4px;
        }

        .sidebar-menu::-webkit-scrollbar-thumb:hover {
            background: rgba(255, 255, 255, 0.4);
        }

        .sidebar .nav-link,
        .offcanvas .nav-link {
            color: rgba(255, 255, 255, 0.75);
            padding: 0.75rem 1.25rem;
            font-size: 0.9rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            border-radius: 0.5rem;
            margin: 0.2rem 0.75rem;
            text-decoration: none;
            transition: all 0.15s ease-in-out;
        }

        .sidebar .nav-link:hover,
        .sidebar .nav-link.active,
        .offcanvas .nav-link:hover,
        .offcanvas .nav-link.active {
            color: #FFFFFF;
            background-color: rgba(255, 255, 255, 0.12);
        }

        .sidebar .nav-link i,
        .offcanvas .nav-link i {
            font-size: 1.1rem;
        }

        .sidebar .nav-section,
        .offcanvas .nav-section {
            font-size: 0.7rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
            color: rgba(255, 255, 255, 0.4);
            padding: 1.25rem 1.5rem 0.4rem;
            font-weight: 700;
        }

        /* Main Content wrapper */
        .main-wrapper {
            margin-left: 248px;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .topbar {
            height: 64px;
            background-color: var(--dn-surface);
            border-bottom: 1px solid var(--dn-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 1.5rem;
            position: sticky;
            top: 0;
            z-index: 1030;
        }

        .content-body {
            padding: 1.5rem;
            flex: 1;
        }

        .card-custom {
            background-color: var(--dn-surface);
            border: 1px solid var(--dn-border);
            border-radius: 0.75rem;
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.05);
        }

        @media (max-width: 1199.98px) {
            .sidebar {
                display: none;
            }

            .main-wrapper {
                margin-left: 0;
            }
        }

        /* Aquiry-inspired CRM navigation */
        .sidebar { width:264px; background:#292b3a; border-right:1px solid rgba(255,255,255,.06); box-shadow:4px 0 18px rgba(31,32,43,.08); }
        .main-wrapper { margin-left:264px; }
        .sidebar .brand { height:65px; padding:0 1.2rem; background:#252735; border-bottom-color:rgba(255,255,255,.07); }
        .sidebar .brand img { filter:brightness(0) invert(1); }
        .sidebar-menu { padding:.45rem .55rem 1rem !important; }
        .sidebar .nav-section,.offcanvas .nav-section { padding:1rem .85rem .38rem; color:#8e91a4; font-size:.62rem; letter-spacing:.1em; }
        .sidebar .nav-link,.offcanvas .nav-link { min-height:39px; padding:.55rem .72rem; margin:.08rem 0; gap:.7rem; border-radius:.42rem; color:#c4c5cf; font-size:.79rem; font-weight:500; position:relative; }
        .sidebar .nav-link i,.offcanvas .nav-link i { width:1.25rem; text-align:center; color:#9ea1b2; font-size:.96rem; }
        .sidebar .nav-link:hover,.offcanvas .nav-link:hover { color:#fff; background:rgba(255,255,255,.055); transform:translateX(2px); }
        .sidebar .nav-link.active,.offcanvas .nav-link.active { color:#fff; background:linear-gradient(90deg,var(--dn-teal),var(--dn-emerald)); box-shadow:0 4px 12px rgba(8,168,115,.24); }
        .sidebar .nav-link.active i,.offcanvas .nav-link.active i { color:#fff; }
        .sidebar .nav-section:not(:first-child) { margin-top:.45rem; border-top:1px solid rgba(255,255,255,.045); }
        .topbar { height:65px; padding:0 1.15rem; border-bottom-color:#e9e9ef; box-shadow:0 1px 5px rgba(42,43,57,.035); }
        .content-body { padding:1.15rem; }
        @media (max-width:1199.98px) { .main-wrapper{margin-left:0}.offcanvas{background:#292b3a !important} }
    </style>
    <link rel="stylesheet" href="{{ asset('admin/assets/css/dhanode-admin.css') }}">
    @stack('styles')
    <link rel="stylesheet" href="{{ asset('admin/assets/css/dhanode-workspace.css') }}?v=1">
    <script defer src="{{ asset('admin/assets/js/dhanode-workspace.js') }}?v=1"></script>
</head>

<body class="dn-workspace layout-{{ $uiPreferences->layout_density ?? 'comfortable' }} layout-{{ $uiPreferences->sidebar_mode ?? 'expanded' }}">
    <!-- Desktop Sidebar -->
    <aside class="sidebar">
        <div class="brand">
            <a href="/admin/dashboard/owner-dashboard" class="d-flex align-items-center text-decoration-none">
                <img src="{{ asset('admin/assets/images/fav.png') }}" alt="" width="32" height="32">
                <span class="dn-brand-wordmark ms-2">Dhanode<small>Click. Connect. Continue.</small></span>
            </a>
        </div>
        <div class="sidebar-menu py-2">
            <div class="nav-section">Main</div>
            <a href="/admin/dashboard/owner-dashboard"
                class="nav-link {{ request()->is('admin/dashboard*') ? 'active' : '' }}">
                <i class="bi bi-grid-1x2"></i> Dashboard
            </a>

            <div class="nav-section">Core Apps</div>
            <a href="/admin/leads/lead-list" class="nav-link {{ request()->is('admin/leads*') ? 'active' : '' }}">
                <i class="bi bi-funnel"></i> Leads CRM
            </a>
            <a href="{{ route('platform-admin.reports.index') }}" class="nav-link {{ request()->routeIs('platform-admin.reports.*') ? 'active' : '' }}">
                <i class="bi bi-bar-chart-line"></i> Reports
            </a>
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
            <a href="/admin/ai-training/training-questions" class="nav-link {{ request()->is('admin/ai-training/training-questions') ? 'active' : '' }}"><i class="bi bi-chat-square-text"></i> Business Q&amp;A</a>
            <a href="/admin/ai-training/ai-provider-settings" class="nav-link {{ request()->is('admin/ai-training/ai-provider-settings') ? 'active' : '' }}"><i class="bi bi-cpu"></i> AI Model Setup</a>
            <a href="/admin/ai-content/product-catalog" class="nav-link {{ request()->is('admin/ai-content/product-catalog') ? 'active' : '' }}"><i class="bi bi-box-seam"></i> Product Catalog</a>
            <a href="/admin/ai-content/brand-ambassadors" class="nav-link {{ request()->is('admin/ai-content/brand-ambassadors') ? 'active' : '' }}"><i class="bi bi-person-bounding-box"></i> Brand Ambassadors</a>
            <a href="/admin/ai-content/image-generation" class="nav-link {{ request()->is('admin/ai-content/image-generation') ? 'active' : '' }}"><i class="bi bi-image"></i> AI Image Generator</a>
            <a href="/admin/ai-content/video-generation" class="nav-link {{ request()->is('admin/ai-content/video-generation') ? 'active' : '' }}"><i class="bi bi-camera-video"></i> AI Video Generator</a>
            <a href="/admin/ai-content/motion-studio" class="nav-link {{ request()->is('admin/ai-content/motion-studio') ? 'active' : '' }}"><i class="bi bi-film"></i> AI Motion Studio</a>
            <a href="/admin/ai-content/generated-assets" class="nav-link {{ request()->is('admin/ai-content/generated-assets') ? 'active' : '' }}"><i class="bi bi-collection"></i> AI Library</a>
            <a href="/admin/ai-content/content-projects" class="nav-link {{ request()->is('admin/ai-content/content-projects') ? 'active' : '' }}"><i class="bi bi-magic"></i> AI Content Studio</a>
            <a href="/admin/meta-ads/campaign-list"
                class="nav-link {{ request()->is('admin/meta-ads*') ? 'active' : '' }}">
                <i class="bi bi-meta"></i> Meta Ads
            </a>

            <div class="nav-section">Management</div>
            @if(app(\App\Services\Auth\RbacService::class)->allows($webPermissionCodes ?? [], 'voice.view'))
                <a href="{{ route('admin.voice-calling') }}" class="nav-link {{ request()->routeIs('admin.voice-calling') ? 'active' : '' }}"><i class="bi bi-telephone-outbound"></i> Voice Calling</a>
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
            <a href="/admin/billing-credits/current-plan"
                class="nav-link {{ request()->is('admin/billing-credits*') ? 'active' : '' }}">
                <i class="bi bi-credit-card"></i> Billing & Credits
            </a>
            <a href="/admin/integrations-system/integration-connections"
                class="nav-link {{ request()->is('admin/integrations-system*') ? 'active' : '' }}">
                <i class="bi bi-gear"></i> System Settings
            </a>
        </div>
    </aside>

    <!-- Main Wrapper -->
    <div class="main-wrapper">
        <!-- Topbar -->
        <header class="topbar">
            <div class="d-flex align-items-center gap-3">
                <button class="btn btn-sm btn-outline-secondary d-xl-none" type="button" data-bs-toggle="offcanvas"
                    data-bs-target="#mobileSidebar">
                    <i class="bi bi-list fs-5"></i>
                </button>
                <div class="d-none d-md-flex align-items-center gap-2">
                    <span class="badge bg-navy text-white px-2.5 py-1.5 rounded-pill"><i
                            class="bi bi-briefcase me-1"></i>
                        {{ session('active_business_name', 'No business selected') }}</span>
                    <span class="badge bg-teal text-white px-2.5 py-1.5 rounded-pill"><i
                            class="bi bi-geo-alt me-1"></i> {{ session('active_branch_name') ?: 'Business level' }}</span>
                </div>
            </div>

            <div class="d-flex align-items-center gap-3">
                <div class="dropdown">
                    <button class="btn btn-sm btn-light border dropdown-toggle d-flex align-items-center gap-2"
                        type="button" data-bs-toggle="dropdown">
                        <i class="bi bi-building text-navy"></i>
                        <span>Switch Context</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li>
                            <h6 class="dropdown-header">Active Business</h6>
                        </li>
                        @forelse(($webBusinesses ?? collect()) as $business)
                            <li>
                                <form action="/admin/business-setup/business-switcher/{{ $business->id }}" method="POST">
                                    @csrf
                                    <button class="dropdown-item {{ session('active_business_id') == $business->id ? 'active' : '' }}" type="submit">{{ $business->name }}</button>
                                </form>
                            </li>
                        @empty
                            <li><span class="dropdown-item-text text-muted">No accessible business</span></li>
                        @endforelse
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        <li><a class="dropdown-item" href="/admin/business-setup/business-switcher"><i
                                    class="bi bi-arrow-repeat me-1"></i> Business Switcher</a></li>
                        <li><a class="dropdown-item" href="/admin/branches/branch-switcher"><i
                                    class="bi bi-diagram-2 me-1"></i> Branch Switcher</a></li>
                    </ul>
                </div>

                <div class="dropdown">
                    <button class="btn btn-sm p-0 rounded-circle border border-2 border-emerald" type="button"
                        data-bs-toggle="dropdown">
                        <div class="bg-navy text-white rounded-circle d-flex align-items-center justify-content-center fw-bold"
                            style="width: 36px; height: 36px;">
                            {{ strtoupper(substr(auth()->user()->name ?? 'U', 0, 1)) }}
                        </div>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li>
                            <h6 class="dropdown-header">{{ auth()->user()->name ?? 'User Account' }}</h6>
                        </li>
                        <li><a class="dropdown-item" href="/admin/authentication/profile-security"><i
                                    class="bi bi-person me-2"></i> Profile & Security</a></li>
                        <li><a class="dropdown-item" href="/admin/authentication/session-device-management"><i
                                    class="bi bi-laptop me-2"></i> Sessions & Devices</a></li>
                        <li><a class="dropdown-item" href="/admin/authentication/notification-preferences"><i
                                    class="bi bi-bell me-2"></i> Notifications @if(($webUnreadNotificationCount ?? 0) > 0)<span class="badge bg-danger ms-2">{{ $webUnreadNotificationCount }}</span>@endif</a></li>
                        <li><a class="dropdown-item" href="{{ route('admin.authentication.display-preferences') }}"><i class="bi bi-translate me-2"></i> Language & Layout</a></li>
                        <li><a class="dropdown-item" href="{{ route('admin.integrations-system.privacy-data-controls') }}"><i class="bi bi-shield-check me-2"></i> Privacy & My Data</a></li>
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                        <li>
                            <form action="/admin/authentication/logout" method="POST">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger"><i
                                        class="bi bi-box-arrow-right me-2"></i> Logout</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- Offcanvas Mobile Sidebar -->
        <div class="offcanvas offcanvas-start bg-navy text-white" tabindex="-1" id="mobileSidebar"
            style="width: 280px;">
            <div class="offcanvas-header border-bottom border-secondary border-opacity-25 py-3">
                <a href="/admin/dashboard/owner-dashboard" class="d-flex align-items-center text-decoration-none">
                    <img src="{{ asset('admin/assets/images/logo.png') }}" alt="Dhanode AI"
                        style="max-height: 38px; width: auto; max-width: 180px; object-fit: contain;">
                </a>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas"></button>
            </div>
            <div class="offcanvas-body p-0 sidebar-menu">
                @if(app(\App\Services\Auth\RbacService::class)->allows($webPermissionCodes ?? [], 'voice.view'))
                    <a href="{{ route('admin.voice-calling') }}" class="nav-link {{ request()->routeIs('admin.voice-calling') ? 'active' : '' }}"><i class="bi bi-telephone-outbound"></i> Voice Calling</a>
                @endif
                <div class="py-2">
                    <div class="nav-section">Main</div>
                    <a href="/admin/dashboard/owner-dashboard"
                        class="nav-link {{ request()->is('admin/dashboard*') ? 'active' : '' }}">
                        <i class="bi bi-grid-1x2"></i> Dashboard
                    </a>

                    <div class="nav-section">Core Apps</div>
                    <a href="/admin/leads/lead-list"
                        class="nav-link {{ request()->is('admin/leads*') ? 'active' : '' }}">
                        <i class="bi bi-funnel"></i> Leads CRM
                    </a>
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
                    <a href="/admin/ai-training/training-questions" class="nav-link {{ request()->is('admin/ai-training/training-questions') ? 'active' : '' }}"><i class="bi bi-chat-square-text"></i> Business Q&amp;A</a>
                    <a href="/admin/ai-training/ai-provider-settings" class="nav-link {{ request()->is('admin/ai-training/ai-provider-settings') ? 'active' : '' }}"><i class="bi bi-cpu"></i> AI Model Setup</a>
                    <a href="/admin/ai-content/product-catalog" class="nav-link {{ request()->is('admin/ai-content/product-catalog') ? 'active' : '' }}"><i class="bi bi-box-seam"></i> Product Catalog</a>
            <a href="/admin/ai-content/brand-ambassadors" class="nav-link {{ request()->is('admin/ai-content/brand-ambassadors') ? 'active' : '' }}"><i class="bi bi-person-bounding-box"></i> Brand Ambassadors</a>
            <a href="/admin/ai-content/image-generation" class="nav-link {{ request()->is('admin/ai-content/image-generation') ? 'active' : '' }}"><i class="bi bi-image"></i> AI Image Generator</a>
                    <a href="/admin/ai-content/video-generation" class="nav-link {{ request()->is('admin/ai-content/video-generation') ? 'active' : '' }}"><i class="bi bi-camera-video"></i> AI Video Generator</a>
                    <a href="/admin/ai-content/motion-studio" class="nav-link {{ request()->is('admin/ai-content/motion-studio') ? 'active' : '' }}"><i class="bi bi-film"></i> AI Motion Studio</a>
                    <a href="/admin/ai-content/generated-assets" class="nav-link {{ request()->is('admin/ai-content/generated-assets') ? 'active' : '' }}"><i class="bi bi-collection"></i> AI Library</a>
                    <a href="/admin/ai-content/content-projects" class="nav-link {{ request()->is('admin/ai-content/content-projects') ? 'active' : '' }}"><i class="bi bi-magic"></i> AI Content Studio</a>
                    <a href="/admin/meta-ads/campaign-list"
                        class="nav-link {{ request()->is('admin/meta-ads*') ? 'active' : '' }}">
                        <i class="bi bi-meta"></i> Meta Ads
                    </a>

                    <div class="nav-section">Management</div>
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
                    <a href="/admin/billing-credits/current-plan"
                        class="nav-link {{ request()->is('admin/billing-credits*') ? 'active' : '' }}">
                        <i class="bi bi-credit-card"></i> Billing & Credits
                    </a>
                    <a href="/admin/integrations-system/integration-connections"
                        class="nav-link {{ request()->is('admin/integrations-system*') ? 'active' : '' }}">
                        <i class="bi bi-gear"></i> System Settings
                    </a>
                </div>
            </div>
        </div>

        <!-- Content Body -->
        <main class="content-body">
            @if (session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            {{ $slot ?? '' }}
            @yield('content')
        </main>
    </div>

    <!-- Bootstrap 5.3 Bundle JS -->
    <script src="{{ asset('admin/assets/vendor/bootstrap.bundle.min.js') }}"></script>
    @stack('scripts')
</body>

</html>
