<!DOCTYPE html>
@php($uiPreferences=auth()->check() && \Illuminate\Support\Facades\Schema::hasTable('user_ui_preferences') ? \Illuminate\Support\Facades\DB::table('user_ui_preferences')->where('user_id',auth()->id())->first() : null)
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-bs-theme="{{ ($uiPreferences->theme ?? 'light') === 'system' ? 'auto' : ($uiPreferences->theme ?? 'light') }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Dhanode AI - Business Admin' }}</title>

    <!-- Favicon -->
    <link rel="icon" type="image/png" href="{{ asset('admin/assets/images/fav.png') }}?v=2">
    <link rel="shortcut icon" href="{{ asset('admin/assets/images/fav.png') }}?v=2">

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
        /* The open page's item never scrolls out of the menu: it sticks to the top or bottom edge while the rest scrolls. */
        .sidebar .dn-nav-tree .nav-link.active,.offcanvas .dn-nav-tree .nav-link.active { position:sticky; top:.25rem; bottom:.25rem; z-index:3; }
        /* The page's name, pinned in the middle of the top bar. */
        .dn-topbar-center { display:flex; flex:1 1 auto; justify-content:center; min-width:0; padding:0 .6rem; }
        .dn-current-page { display:inline-flex; align-items:center; gap:.4rem; max-width:150px; min-height:33px; padding:.3rem .9rem; border-radius:999px; background:linear-gradient(90deg,var(--dn-teal),var(--dn-emerald)); color:#fff; font-size:.82rem; font-weight:700; letter-spacing:.01em; white-space:nowrap; box-shadow:0 4px 12px rgba(8,168,115,.24); }
        .dn-current-page > span { overflow:hidden; text-overflow:ellipsis; }
        @media (min-width:768px) { .dn-current-page { max-width:260px; } }
        @media (min-width:1200px) { .dn-current-page { max-width:340px; } }
        .topbar { height:65px; padding:0 1.15rem; border-bottom-color:#e9e9ef; box-shadow:0 1px 5px rgba(42,43,57,.035); }
        .content-body { padding:1.15rem; }
        @media (max-width:1199.98px) { .main-wrapper{margin-left:0}.offcanvas{background:#292b3a !important} }
    </style>
    <link rel="stylesheet" href="{{ asset('admin/assets/css/dhanode-admin.css') }}?v={{ filemtime(public_path('admin/assets/css/dhanode-admin.css')) }}">
    @stack('styles')
    <link rel="stylesheet" href="{{ asset('admin/assets/css/dhanode-workspace.css') }}?v={{ filemtime(public_path('admin/assets/css/dhanode-workspace.css')) }}">
    <link rel="stylesheet" href="{{ asset('admin/assets/css/dhanode-crm.css') }}?v={{ filemtime(public_path('admin/assets/css/dhanode-crm.css')) }}">
    @stack('page-styles')
    <script defer src="{{ asset('admin/assets/js/dhanode-workspace.js') }}?v={{ filemtime(public_path('admin/assets/js/dhanode-workspace.js')) }}"></script>
    <script defer src="{{ asset('admin/assets/js/dhanode-sidebar.js') }}?v={{ filemtime(public_path('admin/assets/js/dhanode-sidebar.js')) }}"></script>
</head>

@php($sidebarMode = $uiPreferences->sidebar_mode ?? 'expanded')
{{-- Personal pages (privacy, data export, account deletion) skip the permission middleware that shares the
     person's permissions, so they are worked out here: the menu must be the same on every page. --}}
@php($webAccessContext = ! isset($webPermissionCodes) && auth()->check() && session('active_business_id') ? rescue(fn () => app(\App\Services\Auth\WebTenantAccessService::class)->context(auth()->user()), null, false) : null)
@php($webPermissionCodes ??= $webAccessContext->permissions ?? [])
@php($webIsBusinessOwner ??= (bool) ($webAccessContext->is_owner ?? false))
@php($businessSidebar = app(\App\Services\Workspace\BusinessSidebar::class)->build($webPermissionCodes ?? [], $uiPreferences->sidebar_layout ?? null))
@php($canTrainAi = app(\App\Services\Auth\RbacService::class)->allows($webPermissionCodes ?? [], 'ai_training.view'))
<body class="dn-workspace dn-crm layout-{{ $uiPreferences->layout_density ?? 'comfortable' }} layout-{{ $sidebarMode }}" data-sidebar-preference="{{ $sidebarMode }}">
    <script>
        // Keep the sidebar as it was left on the last page, until the saved preference itself changes.
        try {
            const [preference, mode] = (localStorage.getItem('dn.sidebar') || '').split(':');
            if (preference === document.body.dataset.sidebarPreference) document.body.classList.toggle('layout-collapsed', mode === 'collapsed');
        } catch { /* Private browsing: the saved preference is used. */ }
    </script>
    <!-- Desktop Sidebar -->
    <aside class="sidebar">
        <div class="brand">
            <x-workspace.brand href="/admin/dashboard/owner-dashboard" label="Dhanode dashboard" />
        </div>
        <div class="sidebar-menu">
            @include('layouts.partials.business-menu', ['navMenu' => 'desktop'])
        </div>
        @if ($canTrainAi)<x-workspace.ai-promo />@endif
    </aside>
    {{-- Runs before the first paint (data-cfasync keeps Cloudflare Rocket Loader from deferring it), so the menu
         does not jump: it keeps the scroll position of the last page, and the open page's item is centred
         only when it would otherwise be hidden or sit under the fade at the bottom. --}}
    <script data-cfasync="false">
        (() => {
            const menu = document.querySelector('.sidebar .sidebar-menu');
            if (!menu) return;
            const key = 'dn.sidebar.scroll';
            try { menu.scrollTop = Number(sessionStorage.getItem(key)) || 0; } catch { /* Storage blocked: start at the top. */ }
            const active = menu.querySelector('.nav-link.active');
            if (active) {
                const box = menu.getBoundingClientRect(), item = active.getBoundingClientRect();
                if (item.top < box.top + 8 || item.bottom > box.bottom - 32) menu.scrollTop += item.top - box.top - (box.height - item.height) / 2;
            }
            addEventListener('pagehide', () => { try { sessionStorage.setItem(key, String(Math.round(menu.scrollTop))); } catch { /* Not saved. */ } });
        })();
    </script>

    <!-- Main Wrapper -->
    <div class="main-wrapper">
        <!-- Topbar -->
        <header class="topbar">
            <div class="dn-topbar-start">
                <button class="dn-icon-button d-xl-none" type="button" data-bs-toggle="offcanvas"
                    data-bs-target="#mobileSidebar" aria-controls="mobileSidebar" aria-label="Open menu">
                    <x-lucide name="list" />
                </button>
                <button class="dn-icon-button dn-menu-toggle d-none d-xl-inline-flex" type="button" aria-label="Toggle navigation">
                    <x-lucide name="list" />
                </button>
                <div class="dropdown d-none d-md-block">
                    <button class="dn-pill dn-pill-dark" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Choose business">
                        <x-lucide name="briefcase-business" size="16" />
                        <span>{{ session('active_business_name', 'No business selected') }}</span>
                    </button>
                    <ul class="dropdown-menu"><x-workspace.context-menu show="businesses" /></ul>
                </div>
                <div class="dropdown d-none d-md-block">
                    <button class="dn-pill" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="Choose branch">
                        <x-lucide name="map-pin" size="18" />
                        <span>{{ session('active_branch_name') ?: 'All Branches' }}</span>
                    </button>
                    <ul class="dropdown-menu"><x-workspace.context-menu show="branches" /></ul>
                </div>
            </div>

            @php($dnCurrentPage = trim(strip_tags($__env->yieldPushContent('dn-current-page'))) ?: (collect($businessSidebar['sections'] ?? [])->flatMap(fn ($section) => $section['items'])->firstWhere('active', true)['label'] ?? null))
            @if($dnCurrentPage)
            <div class="dn-topbar-center" data-current-page aria-label="Current page">
                <span class="dn-current-page" title="You are on: {{ $dnCurrentPage }}"><x-lucide name="map-pin" size="15" /><span>{{ $dnCurrentPage }}</span></span>
            </div>
            @endif
            <div class="dn-topbar-end">
                <div class="dropdown">
                    <button class="dn-select-button" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <x-lucide name="building-2" size="18" />
                        <span class="d-none d-md-inline">Switch Business</span>
                        <span class="d-md-none"><span class="visually-hidden">Switch Business: </span>{{ session('active_branch_name') ?: session('active_business_name', 'Choose business') }}</span>
                        <x-lucide name="chevron-down" size="18" />
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <x-workspace.context-menu />
                        <li><hr class="dropdown-divider"></li>
                        <li><a class="dropdown-item" href="/admin/business-setup/business-switcher"><x-lucide name="repeat" size="16" /> Business Switcher</a></li>
                        @if($webIsBusinessOwner ?? false)
                        <li><a class="dropdown-item" href="{{ route('admin.business-setup.create-business') }}"><x-lucide name="plus" size="16" /> Register another business</a></li>
                        @endif
                        <li><a class="dropdown-item" href="/admin/branches/branch-switcher"><x-lucide name="network" size="16" /> Branch Switcher</a></li>
                    </ul>
                </div>

                <a href="{{ route('admin.integrations-system.notifications') }}" class="dn-icon-button" aria-label="Notifications{{ ($webUnreadNotificationCount ?? 0) > 0 ? ', '.$webUnreadNotificationCount.' unread' : '' }}">
                    <x-lucide name="bell" />
                    @if(($webUnreadNotificationCount ?? 0) > 0)<span class="dn-count">{{ $webUnreadNotificationCount > 99 ? '99+' : $webUnreadNotificationCount }}</span>@endif
                </a>

                <div class="dropdown">
                    <button class="dn-avatar" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Account menu">{{ mb_strtoupper(mb_substr(auth()->user()->name ?? 'U', 0, 1)) }}</button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><h6 class="dropdown-header">{{ auth()->user()->name ?? 'User Account' }}</h6></li>
                        <li><a class="dropdown-item" href="/admin/authentication/profile-security"><x-lucide name="user" size="16" /> My Profile</a></li>
                        <li><a class="dropdown-item" href="/admin/authentication/session-device-management"><x-lucide name="laptop" size="16" /> Logged-in Devices</a></li>
                        <li><a class="dropdown-item" href="/admin/authentication/notification-preferences"><x-lucide name="bell" size="16" /> Notification Settings</a></li>
                        <li><a class="dropdown-item" href="{{ route('admin.authentication.display-preferences') }}"><x-lucide name="languages" size="16" /> Language</a></li>
                        <li><a class="dropdown-item" href="{{ route('admin.integrations-system.privacy-data-controls') }}"><x-lucide name="shield-check" size="16" /> Privacy</a></li>
                        <li><a class="dropdown-item" href="{{ route('admin.integrations-system.support-tickets') }}"><x-lucide name="circle-help" size="16" /> Help & Support</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="/admin/authentication/logout" method="POST">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger"><x-lucide name="log-out" size="16" /> Logout</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <!-- Offcanvas Mobile Sidebar -->
        <div class="offcanvas offcanvas-start" tabindex="-1" id="mobileSidebar" aria-label="Navigation">
            <div class="offcanvas-header">
                <x-workspace.brand href="/admin/dashboard/owner-dashboard" label="Dhanode dashboard" />
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close menu"></button>
            </div>
            <div class="offcanvas-body sidebar-menu">
                @include('layouts.partials.business-menu', ['navMenu' => 'mobile'])
            </div>
            @if ($canTrainAi)<x-workspace.ai-promo />@endif
        </div>

        <!-- Content Body -->
        <main class="content-body">
            @php($pageContent = $__env->yieldContent('content'))
            @foreach (['success' => ['success', 'check-circle-fill'], 'warning' => ['warning', 'exclamation-triangle-fill'], 'error' => ['danger', 'exclamation-triangle-fill']] as $flash => [$alertStyle, $alertIcon])
                {{-- Some pages print the message themselves. It must not appear twice. --}}
                @if (is_string(session($flash)) && ! str_contains($pageContent, e(session($flash))))
                    <div class="alert alert-{{ $alertStyle }} alert-dismissible fade show" role="alert">
                        <i class="bi bi-{{ $alertIcon }} me-2"></i> {{ session($flash) }}
                        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif
            @endforeach

            {{ $slot ?? '' }}
            {!! $pageContent !!}
        </main>
    </div>

    <!-- Bootstrap 5.3 Bundle JS -->
    <script src="{{ asset('admin/assets/vendor/bootstrap.bundle.min.js') }}"></script>
    @stack('scripts')
</body>

</html>
