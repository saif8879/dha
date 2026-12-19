<!doctype html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Control Center') Dhanode</title>
    <style>
        :root {
            --navy: #061a3a;
            --blue: #1677ff;
            --cyan: #38bdf8;
            --ink: #13213c;
            --muted: #70809c;
            --line: #e3eaf4;
            --bg: #f5f8fd;
            --good: #079669;
            --bad: #dc3545
        }

        * {
            box-sizing: border-box
        }

        body {
            margin: 0;
            font-family: Inter, Segoe UI, Arial, sans-serif;
            background: var(--bg);
            color: var(--ink)
        }

        a {
            text-decoration: none;
            color: inherit
        }

        .sidebar {
            position: fixed;
            inset: 0 auto 0 0;
            width: 244px;
            background: linear-gradient(180deg, #061a3a, #0b2a5a);
            color: #fff;
            padding: 22px 14px;
            overflow: auto
        }

        .brand {
            font-size: 23px;
            font-weight: 900;
            padding: 4px 10px 24px
        }

        .brand small {
            display: block;
            font-size: 10px;
            letter-spacing: 2px;
            color: #8dc9ff;
            margin-top: 3px
        }

        .nav-label {
            font-size: 10px;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            color: #7896bc;
            margin: 18px 12px 7px
        }

        .nav a {
            display: flex;
            gap: 10px;
            padding: 11px 12px;
            border-radius: 10px;
            color: #c7d8ee;
            font-size: 14px;
            margin: 3px 0
        }

        .nav a:hover,
        .nav a.active {
            background: #1677ff;
            color: #fff
        }

        .main {
            margin-left: 244px;
            min-height: 100vh
        }

        .top {
            height: 70px;
            background: #fff;
            border-bottom: 1px solid var(--line);
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 26px;
            position: sticky;
            top: 0;
            z-index: 5
        }

        .content {
            padding: 24px
        }

        .title {
            font-size: 24px;
            font-weight: 850;
            margin: 0
        }

        .subtitle {
            color: var(--muted);
            font-size: 13px;
            margin-top: 5px
        }

        .grid {
            display: grid;
            gap: 14px
        }

        .kpis {
            grid-template-columns: repeat(4, minmax(0, 1fr));
            margin: 20px 0
        }

        .card {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 15px;
            padding: 18px;
            box-shadow: 0 4px 20px #254c7810
        }

        .kpi b {
            font-size: 27px;
            display: block;
            margin-top: 8px
        }

        .kpi span {
            font-size: 12px;
            color: var(--muted)
        }

        .row2 {
            grid-template-columns: 1.25fr .75fr
        }

        .table-wrap {
            overflow: auto
        }

        table {
            width: 100%;
            border-collapse: collapse;
            font-size: 13px
        }

        th {
            text-align: left;
            color: var(--muted);
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: .6px;
            padding: 11px;
            border-bottom: 1px solid var(--line)
        }

        td {
            padding: 12px 11px;
            border-bottom: 1px solid #edf1f7;
            vertical-align: middle
        }

        /* Very long names wrap instead of pushing the other columns out of view. */
        td:not([colspan]) {
            max-width: 340px;
            overflow-wrap: break-word
        }

        .badge {
            display: inline-block;
            padding: 4px 9px;
            border-radius: 20px;
            background: #e7f1ff;
            color: #0969da;
            font-size: 11px;
            font-weight: 700
        }

        .badge.active,
        .badge.completed,
        .badge.connected {
            background: #dcfce7;
            color: #08784f
        }

        .badge.failed,
        .badge.suspended {
            background: #fee2e2;
            color: #b91c1c
        }

        .btn {
            border: 0;
            border-radius: 9px;
            padding: 9px 13px;
            background: var(--blue);
            color: #fff;
            font-weight: 700;
            cursor: pointer
        }

        .btn.secondary {
            background: #edf3fb;
            color: #214268
        }

        .btn.danger {
            background: #fee2e2;
            color: #b91c1c
        }

        .action-icon-btn {
            width: 30px;
            height: 30px;
            border-radius: 8px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #f1f5f9;
            color: #475569;
            border: 1px solid #e2e8f0;
            transition: all 0.2s ease;
            text-decoration: none;
            cursor: pointer;
        }

        .action-icon-btn:hover {
            background: var(--blue);
            color: #ffffff;
            border-color: var(--blue);
            transform: translateY(-2px);
            box-shadow: 0 4px 10px rgba(22, 119, 255, 0.28);
        }

        .filter {
            display: flex;
            gap: 9px;
            margin: 18px 0
        }

        .input,
        select {
            border: 1px solid #d9e2ef;
            border-radius: 10px;
            padding: 10px 12px;
            background: #fff;
            min-height: 40px
        }

        .filter .input {
            min-width: 300px
        }

        .flash {
            padding: 12px 18px;
            background: #ecfdf5;
            color: #065f46;
            border: 1px solid #10b981;
            border-radius: 12px;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            font-weight: 600;
            font-size: 13.5px;
            box-shadow: 0 4px 14px rgba(16, 185, 129, 0.12);
            transition: opacity 0.5s cubic-bezier(0.4, 0, 0.2, 1), transform 0.5s cubic-bezier(0.4, 0, 0.2, 1), max-height 0.5s ease, margin 0.5s ease, padding 0.5s ease;
        }

        .flash.fade-out, .flash-error.fade-out {
            opacity: 0;
            transform: translateY(-8px);
            max-height: 0;
            margin-bottom: 0;
            padding-top: 0;
            padding-bottom: 0;
            overflow: hidden;
            border: none;
        }

        .flash-error {
            padding: 12px 18px;
            background: #fef2f2;
            color: #991b1b;
            border: 1px solid #ef4444;
            border-radius: 12px;
            margin-bottom: 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            font-weight: 600;
            font-size: 13.5px;
            box-shadow: 0 4px 14px rgba(239, 68, 68, 0.1);
            transition: opacity 0.5s cubic-bezier(0.4, 0, 0.2, 1), transform 0.5s cubic-bezier(0.4, 0, 0.2, 1), max-height 0.5s ease, margin 0.5s ease, padding 0.5s ease;
        }

        .alert-close-btn {
            background: transparent;
            border: none;
            cursor: pointer;
            padding: 2px 6px;
            font-size: 18px;
            line-height: 1;
            color: inherit;
            opacity: 0.6;
            transition: opacity 0.15s;
            border-radius: 4px;
        }
        .alert-close-btn:hover {
            opacity: 1;
        }

        .error {
            padding: 10px;
            background: #fee2e2;
            color: #991b1b;
            border-radius: 8px;
            margin-bottom: 10px
        }

        .bars {
            height: 160px;
            display: flex;
            align-items: end;
            gap: 12px;
            padding-top: 15px
        }

        .bar {
            flex: 1;
            text-align: center;
            color: var(--muted);
            font-size: 10px
        }

        .bar i {
            display: block;
            background: linear-gradient(#38bdf8, #1677ff);
            min-height: 4px;
            border-radius: 7px 7px 2px 2px;
            margin-bottom: 6px
        }

        .split {
            display: flex;
            gap: 10px;
            align-items: center
        }

        .right {
            margin-left: auto
        }

        /* Universal Modern Pagination for Admin Panel */
        .pagination, .pagination-wrapper {
            margin-top: 14px;
        }
        nav[role="navigation"] {
            display: flex !important;
            align-items: center !important;
            justify-content: space-between !important;
            flex-wrap: wrap !important;
            gap: 12px !important;
            font-size: 13px !important;
            color: var(--muted) !important;
            padding: 8px 0 !important;
        }
        nav[role="navigation"] svg {
            width: 16px !important;
            height: 16px !important;
            max-width: 16px !important;
            max-height: 16px !important;
            min-width: 16px !important;
            min-height: 16px !important;
            display: inline-block !important;
            vertical-align: middle !important;
        }
        nav[role="navigation"] > div {
            display: flex !important;
            align-items: center !important;
            gap: 10px !important;
            flex-wrap: wrap !important;
        }
        nav[role="navigation"] a,
        nav[role="navigation"] span[aria-current="page"] > span,
        nav[role="navigation"] span[aria-disabled="true"] > span {
            display: inline-flex !important;
            align-items: center !important;
            justify-content: center !important;
            min-width: 32px !important;
            height: 32px !important;
            padding: 0 10px !important;
            border-radius: 8px !important;
            font-size: 13px !important;
            font-weight: 600 !important;
            text-decoration: none !important;
            border: 1px solid #e2e8f0 !important;
            background: #ffffff !important;
            color: var(--ink) !important;
            transition: all 0.15s ease !important;
        }
        nav[role="navigation"] a:hover {
            background: #f1f5f9 !important;
            border-color: #cbd5e1 !important;
            color: var(--blue) !important;
        }
        nav[role="navigation"] span[aria-current="page"] > span {
            background: var(--blue) !important;
            color: #ffffff !important;
            border-color: var(--blue) !important;
            box-shadow: 0 2px 6px rgba(22, 119, 255, 0.28) !important;
        }
        nav[role="navigation"] span[aria-disabled="true"] > span {
            opacity: 0.45 !important;
            cursor: not-allowed !important;
            background: #f8fafc !important;
        }
        nav[role="navigation"] p {
            margin: 0 !important;
            font-size: 12px !important;
            color: var(--muted) !important;
        }

        .mobile-menu {
            display: none
        }

        @media(max-width:900px) {
            .sidebar {
                transform: translateX(-100%)
            }

            .main {
                margin-left: 0
            }

            .kpis {
                grid-template-columns: repeat(2, 1fr)
            }

            .row2 {
                grid-template-columns: 1fr
            }

            .content {
                padding: 14px
            }

            .filter {
                flex-wrap: wrap
            }

            .filter .input {
                min-width: 0;
                flex: 1
            }

            .mobile-menu {
                display: inline
            }

            .top {
                padding: 0 14px
            }
        }

        @media(max-width:520px) {
            .kpis {
                grid-template-columns: 1fr 1fr
            }

            .card {
                padding: 13px
            }
        }
    </style>
    <link rel="stylesheet" href="{{ asset('admin/assets/css/dhanode-workspace.css') }}?v={{ filemtime(public_path('admin/assets/css/dhanode-workspace.css')) }}">
    <script defer src="{{ asset('admin/assets/js/dhanode-workspace.js') }}?v={{ filemtime(public_path('admin/assets/js/dhanode-workspace.js')) }}"></script>
</head>

<body class="dn-workspace dn-platform">
    <aside class="sidebar">
        <div class="brand"><x-workspace.brand :href="route('platform-admin.dashboard')" role="Super Admin" label="Dhanode Super Admin home" /></div>
        <div class="nav">
            <div class="nav-label">Overview</div><a
                class="{{ request()->routeIs('platform-admin.dashboard') ? 'active' : '' }}"
                href="{{ route('platform-admin.dashboard') }}"><x-lucide name="layout-grid" size="18" />Platform Dashboard</a>
            <div class="nav-label">Tenancy</div><a
                class="{{ request()->routeIs('platform-admin.tenant-governance.*') ? 'active' : '' }}"
                href="{{ route('platform-admin.tenant-governance.index') }}"><x-lucide name="briefcase-business" size="18" />Tenant Governance</a><a
                class="{{ request()->routeIs('platform-admin.businesses.*') || request()->routeIs('platform-admin.branches.*') ? 'active' : '' }}"
                href="{{ route('platform-admin.businesses.index') }}"><x-lucide name="building-2" size="18" />Businesses & Branches</a><a
                class="{{ request()->routeIs('platform-admin.memberships.*') ? 'active' : '' }}"
                href="{{ route('platform-admin.memberships.index') }}"><x-lucide name="network" size="18" />Memberships</a><a
                class="{{ request()->routeIs('platform-admin.invitations.*') ? 'active' : '' }}"
                href="{{ route('platform-admin.invitations.index') }}"><x-lucide name="user-plus" size="18" />Staff Invitations</a><a
                class="{{ request()->routeIs('platform-admin.users.*') ? 'active' : '' }}"
                href="{{ route('platform-admin.users.index') }}"><x-lucide name="users" size="18" />Users & Access</a><a
                class="{{ request()->routeIs('platform-admin.roles.*') ? 'active' : '' }}"
                href="{{ route('platform-admin.roles.index') }}"><x-lucide name="circle-check" size="18" />Roles & Permissions</a><a
                class="{{ request()->routeIs('platform-admin.leads.*') ? 'active' : '' }}"
                href="{{ route('platform-admin.leads.index') }}"><x-lucide name="filter" size="18" />Total Leads</a><a
                class="{{ request()->routeIs('platform-admin.reports.*') ? 'active' : '' }}"
                href="{{ route('platform-admin.reports.index') }}"><x-lucide name="chart-column-increasing" size="18" />Reports</a><a
                class="{{ request()->routeIs('platform-admin.whatsapp.*') ? 'active' : '' }}"
                href="{{ route('platform-admin.whatsapp.index') }}"><x-lucide name="message-circle-more" size="18" />Connected WhatsApp</a><a
                class="{{ request()->routeIs('platform-admin.whatsapp-kyc.*') ? 'active' : '' }}"
                href="{{ route('platform-admin.whatsapp-kyc.index') }}"><x-lucide name="shield-check" size="18" />WhatsApp KYC</a>
            <div class="nav-label">AI & Billing</div><a
                class="{{ request()->routeIs('platform-admin.ai-requests.*') ? 'active' : '' }}"
                href="{{ route('platform-admin.ai-requests.index') }}"><x-lucide name="bot" size="18" />AI Requests</a><a
                class="{{ request()->routeIs('platform-admin.ai') ? 'active' : '' }}"
                href="{{ route('platform-admin.ai') }}"><x-lucide name="cpu" size="18" />AI Operations</a><a
                class="{{ request()->routeIs('platform-admin.generation-control*') ? 'active' : '' }}"
                href="{{ route('platform-admin.generation-control') }}"><x-lucide name="wand-sparkles" size="18" />Generation Control</a><a
                class="{{ request()->routeIs('platform-admin.brand-ambassadors.*') ? 'active' : '' }}"
                href="{{ route('platform-admin.brand-ambassadors.index') }}"><x-lucide name="contact-round" size="18" />Brand Ambassadors</a><a
                class="{{ request()->routeIs('platform-admin.brand-kits.*') ? 'active' : '' }}"
                href="{{ route('platform-admin.brand-kits.index') }}"><x-lucide name="package" size="18" />Brand Kits</a><a
                class="{{ request()->routeIs('platform-admin.creative-collections.*') ? 'active' : '' }}"
                href="{{ route('platform-admin.creative-collections.index') }}"><x-lucide name="library" size="18" />Image &amp; Video Collections</a><a
                class="{{ request()->routeIs('platform-admin.orders.*') && request()->query('tab') !== 'invoices' ? 'active' : '' }}"
                href="{{ route('platform-admin.orders.index') }}"><x-lucide name="indian-rupee" size="18" />Orders</a><a
                class="{{ request()->routeIs('platform-admin.invoices.*') || (request()->routeIs('platform-admin.orders.*') && request()->query('tab') === 'invoices') ? 'active' : '' }}"
                href="{{ route('platform-admin.orders.index', ['tab' => 'invoices']) }}">Invoices</a><a
                class="{{ request()->routeIs('platform-admin.plans.*') ? 'active' : '' }}"
                href="{{ route('platform-admin.plans.index') }}"><x-lucide name="list" size="18" />Plans &amp; Features</a><a
                href="{{ route('super-admin.plans-revenue.coupons') }}"><x-lucide name="tag" size="18" />Discount Coupons</a><a
                class="{{ request()->routeIs('platform-admin.credits') ? 'active' : '' }}"
                href="{{ route('platform-admin.credits') }}"><x-lucide name="wallet" size="18" />Credit Wallets</a>
            <div class="nav-label">System</div>
                {{-- <a class="{{ request()->routeIs('platform-admin.mobile-navigation.*') ? 'active' : '' }}" href="{{ route('platform-admin.mobile-navigation.index') }}"><x-lucide name="smartphone" size="18" />Mobile Navigation</a> --}}
                <a
                class="{{ request()->routeIs('platform-admin.training-demo.*') ? 'active' : '' }}"
                href="{{ route('platform-admin.training-demo.index') }}"><x-lucide name="calendar-check" size="18" />Product Training Slots</a><a
                class="{{ request()->routeIs('platform-admin.content-takedowns.*') ? 'active' : '' }}"
                href="{{ route('platform-admin.content-takedowns.index') }}"><x-lucide name="circle-alert" size="18" />Content Takedowns</a><a
                href="{{ route('super-admin.operations-support.support-ticket-queue') }}"><x-lucide name="circle-help" size="18" />Support Tickets</a>
                {{-- <a
                class="{{ request()->routeIs('platform-admin.authentication-security.*') ? 'active' : '' }}"
                href="{{ route('platform-admin.authentication-security.index') }}"><x-lucide name="shield-check" size="18" />Authentication Security</a>
                <a
                class="{{ request()->routeIs('platform-admin.web-parity.*') ? 'active' : '' }}"
                href="{{ route('platform-admin.web-parity.index') }}"><x-lucide name="laptop" size="18" />Web Parity Audit</a>
                <a
                class="{{ request()->routeIs('platform-admin.audit') ? 'active' : '' }}"
                href="{{ route('platform-admin.audit') }}"><x-lucide name="file-text" size="18" />Audit Logs</a>
                <a
                class="{{ request()->routeIs('platform-admin.health') ? 'active' : '' }}"
                href="{{ route('platform-admin.health') }}"><x-lucide name="activity" size="18" />System Health</a><a
                class="{{ request()->routeIs('platform-admin.feature-flags') ? 'active' : '' }}"
                href="{{ route('platform-admin.feature-flags') }}"><x-lucide name="zap" size="18" />Feature Flags</a> --}}
        </div>
    </aside>
    <div class="main">
        <header class="top">
            <div><b>Platform Control Center</b>
                <div style="font-size:11px;color:var(--muted)">Live database operations</div>
            </div>
            <div class="split"><span class="badge active">{{ auth()->user()->name }}</span>
                <form method="post" action="{{ route('platform-admin.logout') }}">@csrf<button
                        class="btn secondary">Logout</button></form>
            </div>
        </header>
        <main class="content">
            @if (session('success'))
                <div class="flash" id="appFlashSuccess">
                    <div style="display:flex; align-items:center; gap:10px;">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="flex-shrink:0;"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
                        <span>{{ session('success') }}</span>
                    </div>
                    <button type="button" class="alert-close-btn" onclick="dismissFlash(this.closest('.flash'))" title="Dismiss">&times;</button>
                </div>
            @endif

            @if (session('error'))
                <div class="flash-error" id="appFlashError">
                    <div style="display:flex; align-items:center; gap:10px;">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="flex-shrink:0;"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
                        <span>{{ session('error') }}</span>
                    </div>
                    <button type="button" class="alert-close-btn" onclick="dismissFlash(this.closest('.flash-error'))" title="Dismiss">&times;</button>
                </div>
            @endif

            @if ($errors->any())
                <div class="flash-error">
                    <div style="display:flex; align-items:center; gap:10px;">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="flex-shrink:0;"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                        <span>{{ $errors->first() }}</span>
                    </div>
                    <button type="button" class="alert-close-btn" onclick="dismissFlash(this.closest('.flash-error'))" title="Dismiss">&times;</button>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <script>
    function dismissFlash(el) {
        if (!el) return;
        el.classList.add('fade-out');
        setTimeout(function () {
            el.remove();
        }, 500);
    }

    document.addEventListener('DOMContentLoaded', function () {
        // Auto-dismiss success message after 4.5 seconds
        const successMsg = document.getElementById('appFlashSuccess');
        if (successMsg) {
            setTimeout(function () {
                dismissFlash(successMsg);
            }, 4500);
        }
    });
    </script>
</body>

</html>
