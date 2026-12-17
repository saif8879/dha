@extends('layouts.admin')

@push('page-styles')
    <link rel="stylesheet" href="{{ asset('admin/assets/css/dhanode-dashboard.css') }}?v={{ filemtime(public_path('admin/assets/css/dhanode-dashboard.css')) }}">
@endpush

@section('content')
@php($compare = $metrics['period']['comparison'])
<div class="owner-crm-dashboard" id="crmDashboard" data-view="overview" data-metrics-url="{{ route('admin.dashboard.owner-metrics') }}">
    <svg width="0" height="0" class="dash-defs" aria-hidden="true" focusable="false">
        <defs>
            <linearGradient id="dashFlame" x1="0" y1="1" x2="0" y2="0"><stop offset="0" stop-color="#ffb02e" /><stop offset=".55" stop-color="#ff6a13" /><stop offset="1" stop-color="#f0440e" /></linearGradient>
            <linearGradient id="dashGold" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#ffd766" /><stop offset=".5" stop-color="#f0a51c" /><stop offset="1" stop-color="#b86f07" /></linearGradient>
            <linearGradient id="dashInstagram" x1="0" y1="1" x2="1" y2="0"><stop offset="0" stop-color="#f9a13a" /><stop offset=".5" stop-color="#e1306c" /><stop offset="1" stop-color="#8a3ac8" /></linearGradient>
            <linearGradient id="dashRing" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#0a6cff" /><stop offset="1" stop-color="#0057ea" /></linearGradient>
        </defs>
    </svg>

    <div class="dash-head">
        <div>
            <h1>CRM Dashboard</h1>
            <p>{{ $branchId ? 'Selected branch performance' : 'Complete business performance' }} · <span data-updated>Updated {{ $metrics['updated_at'] }}</span></p>
        </div>
        <div class="dash-head-actions">
            <x-dash.period-menu for="all" :period="$metrics['period']" custom />
            <a href="{{ route('admin.leads.create-lead') }}" class="dash-primary" data-open-lead-form><x-lucide name="plus" size="20" /> Add Lead</a>
        </div>
    </div>

    {{-- Owners without an authenticator see the 2FA reminder here too, not only on My Profile. --}}
    @include('admin.authentication._two-factor-reminder')

    <div class="dash-switch" role="group" aria-label="Dashboard view">
        <button type="button" data-show="overview" aria-pressed="true">Overview</button>
        <button type="button" data-show="inbox" aria-pressed="false">Inbox <span class="dash-switch-count" data-unread hidden></span></button>
    </div>

    <div class="dash-error" data-metrics-error role="alert" hidden>
        <x-lucide name="circle-alert" size="18" /><span></span><button type="button" data-retry>Try again</button>
    </div>

    <div class="dash-overview">
        <div class="dash-kpis" data-panel="kpis">
            <x-dash.kpi icon="users" label="Total customers" path="kpis.customers" :data="$metrics['kpis']['customers']" :comparison="$compare" :note="$compare" :href="route('admin.customers.customer-list')" hint="All saved customers, compared with the total when this period began" />
            <x-dash.kpi icon="filter" label="Open leads" path="kpis.pipeline" :data="$metrics['kpis']['pipeline']" :comparison="$compare" :href="route('admin.leads.pipeline-kanban')" hint="Leads still being worked on, compared with when this period began" />
            <x-dash.kpi icon="flame" tone="flame" label="Hot leads" path="kpis.hot" :data="$metrics['kpis']['hot']" :comparison="$compare" :href="route('admin.leads.lead-list')" hint="Leads in the Hot stage or marked hot by the AI, compared with when this period began" />
            <x-dash.kpi icon="trophy" tone="gold" label="Won leads" path="kpis.won" :data="$metrics['kpis']['won']" :comparison="$compare" :href="route('admin.leads.lead-list')" hint="Leads won in this period, compared with the period before" />
            <x-dash.kpi icon="bot" label="AI replies today" path="kpis.ai_replies" :data="$metrics['kpis']['ai_replies']" comparison="vs this time yesterday" :href="route('admin.whatsapp.whatsapp-inbox')" hint="AI messages sent today, compared with the same time yesterday" />
            <x-dash.kpi icon="indian-rupee" label="Completed service revenue" path="kpis.revenue_minor" format="rupees" :data="$metrics['kpis']['revenue_minor']" :comparison="$compare" hint="Value of services completed in this period, compared with the period before" />
        </div>
    </div>

    <div class="dash-grid">
        <div class="dash-main">@include('admin.dashboard.partials.analytics')</div>
        <div class="dash-inbox-cell"><x-dash.inbox /></div>
    </div>

    <div class="dash-overview dash-more-sections">
        @include('admin.dashboard.partials.team-and-activity')
        @include('admin.dashboard.partials.workspace-activity')
    </div>

    <x-dash.lead-modal :sources="$leadSources" :branches="$webBranches ?? collect()" :branch-id="$branchId" />
    <div class="dash-toasts" data-toasts aria-live="polite"></div>
    <script type="application/json" id="dashMetrics">@json($metrics)</script>
</div>
@endsection

@push('scripts')
    @if (config('broadcasting.default') === 'reverb')
        <script type="application/json" id="dashRealtime">@json(['key' => config('broadcasting.connections.reverb.key'), 'endpoint' => config('reverb.public_url'), 'port' => (int) config('broadcasting.connections.reverb.options.port')])</script>
        <script src="{{ asset('admin/assets/js/whatsapp-realtime.js') }}?v={{ filemtime(public_path('admin/assets/js/whatsapp-realtime.js')) }}"></script>
    @endif
    @foreach (['charts', 'inbox', 'lead-form', 'dashboard'] as $script)
        <script src="{{ asset('admin/assets/js/dashboard/'.$script.'.js') }}?v={{ filemtime(public_path('admin/assets/js/dashboard/'.$script.'.js')) }}"></script>
    @endforeach
@endpush
