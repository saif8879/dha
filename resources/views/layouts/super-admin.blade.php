<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Dhanode AI - Platform Super Admin' }}</title>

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
            --dn-sa-bg: #0B132B;
            --dn-sa-sidebar: #1C2541;
            --dn-sa-accent: #6FFFE9;
            --dn-sa-primary: #3A506B;
            --dn-body-bg: #F0F4F8;
            --dn-border: #CBD5E1;
        }

        body {
            font-family: 'Outfit', -apple-system, BlinkMacSystemFont, sans-serif;
            background-color: var(--dn-body-bg);
            color: #1E293B;
            min-height: 100vh;
        }

        .sa-sidebar {
            width: 256px;
            background-color: var(--dn-sa-sidebar);
            height: 100vh;
            max-height: 100vh;
            position: fixed;
            top: 0;
            left: 0;
            z-index: 1040;
            display: flex;
            flex-direction: column;
        }

        .sa-sidebar .brand {
            height: 64px;
            flex-shrink: 0;
            display: flex;
            align-items: center;
            padding: 0 1.5rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .sa-sidebar .sa-sidebar-menu {
            flex: 1;
            overflow-y: auto;
            overflow-x: hidden;
            scrollbar-width: thin;
            scrollbar-color: rgba(255, 255, 255, 0.2) transparent;
        }

        .sa-sidebar .sa-sidebar-menu::-webkit-scrollbar {
            width: 4px;
        }
        .sa-sidebar .sa-sidebar-menu::-webkit-scrollbar-track {
            background: transparent;
        }
        .sa-sidebar .sa-sidebar-menu::-webkit-scrollbar-thumb {
            background: rgba(255, 255, 255, 0.2);
            border-radius: 4px;
        }

        .sa-sidebar .nav-link {
            color: rgba(255, 255, 255, 0.7);
            padding: 0.7rem 1.25rem;
            font-size: 0.88rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            border-radius: 0.5rem;
            margin: 0.2rem 0.75rem;
        }

        .sa-sidebar .nav-link:hover, .sa-sidebar .nav-link.active {
            color: var(--dn-sa-accent);
            background-color: rgba(255, 255, 255, 0.1);
        }

        .sa-main-wrapper {
            margin-left: 256px;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }

        .sa-topbar {
            height: 64px;
            background-color: #FFFFFF;
            border-bottom: 1px solid var(--dn-border);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 1.5rem;
            position: sticky;
            top: 0;
            z-index: 1030;
        }
    </style>
    @stack('styles')
    <link rel="stylesheet" href="{{ asset('admin/assets/css/dhanode-workspace.css') }}?v={{ filemtime(public_path('admin/assets/css/dhanode-workspace.css')) }}">
    <script defer src="{{ asset('admin/assets/js/dhanode-workspace.js') }}?v={{ filemtime(public_path('admin/assets/js/dhanode-workspace.js')) }}"></script>
</head>
<body class="dn-workspace">
    <!-- Super Admin Sidebar -->
    <aside class="sa-sidebar">
        <div class="brand">
            <x-workspace.brand href="/super-admin/platform-dashboard/platform-overview-dashboard" role="Super Admin" label="Dhanode Super Admin home" />
        </div>
        <div class="sa-sidebar-menu py-2">
            <a href="/super-admin/platform-dashboard/platform-overview-dashboard" class="nav-link {{ request()->is('super-admin/platform-dashboard*') ? 'active' : '' }}">
                <i class="bi bi-speedometer2"></i> Platform Overview
            </a>
            <a href="/super-admin/business-management/business-list" class="nav-link {{ request()->is('super-admin/business-management*') ? 'active' : '' }}">
                <i class="bi bi-buildings"></i> Business Directory
            </a>
            <a href="/super-admin/user-access/platform-user-list" class="nav-link {{ request()->is('super-admin/user-access*') ? 'active' : '' }}">
                <i class="bi bi-person-workspace"></i> User & Access
            </a>
            <a href="/super-admin/masters/languages" class="nav-link {{ request()->is('super-admin/masters*') ? 'active' : '' }}">
                <i class="bi bi-database"></i> Global Masters
            </a>
            <a href="/super-admin/plans-revenue/plans" class="nav-link {{ request()->is('super-admin/plans-revenue*') ? 'active' : '' }}">
                <i class="bi bi-cash-stack"></i> Plans & Revenue
            </a>
            <a href="{{ route('super-admin.plans-revenue.coupons') }}" class="nav-link {{ request()->routeIs('super-admin.plans-revenue.coupons*') ? 'active' : '' }}">
                <i class="bi bi-tag"></i> Discount Coupons
            </a>
            <a href="/super-admin/credits/credit-wallets" class="nav-link {{ request()->is('super-admin/credits*') ? 'active' : '' }}">
                <i class="bi bi-wallet2"></i> Credits Engine
            </a>
            <a href="/super-admin/ai-platform/ai-providers" class="nav-link {{ request()->is('super-admin/ai-platform*') ? 'active' : '' }}">
                <i class="bi bi-cpu"></i> AI Platform Ops
            </a>
            <a href="/super-admin/whatsapp-meta-ops/provider-health" class="nav-link {{ request()->is('super-admin/whatsapp-meta-ops*') ? 'active' : '' }}">
                <i class="bi bi-whatsapp"></i> WhatsApp & Meta Ops
            </a>
            <a href="{{ route('super-admin.operations-support.linkedin-monitor') }}" class="nav-link {{ request()->routeIs('super-admin.operations-support.linkedin-monitor') ? 'active' : '' }}">
                <i class="bi bi-linkedin"></i> LinkedIn Publishing
            </a>
            <a href="{{ route('super-admin.operations-support.social-monitor') }}" class="nav-link {{ request()->routeIs('super-admin.operations-support.social-monitor') ? 'active' : '' }}">
                <i class="bi bi-instagram"></i> Instagram & Threads
            </a>
            <a href="{{ route('super-admin.operations-support.demo-requests') }}" class="nav-link {{ request()->routeIs('super-admin.operations-support.demo-requests') ? 'active' : '' }}">
                <i class="bi bi-calendar-check"></i> Demo Requests
            </a>
            <a href="{{ route('super-admin.operations-support.contact-messages') }}" class="nav-link {{ request()->routeIs('super-admin.operations-support.contact-messages') ? 'active' : '' }}">
                <i class="bi bi-envelope"></i> Contact Messages
            </a>
            <a href="/super-admin/operations-support/support-ticket-queue" class="nav-link {{ request()->is('super-admin/operations-support*') && !request()->routeIs('super-admin.operations-support.demo-requests') && !request()->routeIs('super-admin.operations-support.contact-messages') && !request()->routeIs('super-admin.operations-support.linkedin-monitor') && !request()->routeIs('super-admin.operations-support.social-monitor') ? 'active' : '' }}">
                <i class="bi bi-headset"></i> Support & System
            </a>
        </div>
    </aside>

    <div class="sa-main-wrapper">
        <header class="sa-topbar">
            <div class="d-flex align-items-center gap-2">
                <span class="badge bg-danger text-white px-2.5 py-1.5"><i class="bi bi-shield-lock me-1"></i> Super Admin Scope</span>
            </div>
            <div class="d-flex align-items-center gap-3">
                <div class="dropdown">
                    <button class="btn btn-sm btn-dark dropdown-toggle" type="button" data-bs-toggle="dropdown">
                        <i class="bi bi-shield-user me-1"></i> Platform Admin
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="/super-admin/platform-access/admin-profile-security"><i class="bi bi-person-gear me-2"></i> Security & MFA</a></li>
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form action="/super-admin/logout" method="POST">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger"><i class="bi bi-box-arrow-right me-2"></i> Logout</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </header>

        <main class="p-4 flex-grow-1">
            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif

            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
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
