@extends('layouts.admin')

@push('styles')
<style>
.owner-crm-dashboard{--crm-accent:#8b6cc7;--crm-ink:#292b3a;--crm-muted:#7b7f91}.owner-crm-dashboard .crm-head{margin-bottom:1rem}.owner-crm-dashboard .crm-title{font-size:1.2rem;font-weight:700;margin:0;color:var(--crm-ink)}.owner-crm-dashboard .crm-subtitle{font-size:.78rem;color:var(--crm-muted)}.owner-crm-dashboard .crm-card{background:#fff;border:1px solid #ececf2;border-radius:.65rem;box-shadow:0 .15rem .75rem rgba(36,38,50,.045);height:100%}.owner-crm-dashboard .crm-card-head{padding:.9rem 1rem;border-bottom:1px solid #f0f0f4;display:flex;align-items:center;justify-content:space-between}.owner-crm-dashboard .crm-card-title{font-size:.86rem;font-weight:700;margin:0;color:#353746}.owner-crm-dashboard .crm-body{padding:1rem}.owner-crm-dashboard .metric-icon{width:2.5rem;height:2.5rem;border-radius:.55rem;display:grid;place-items:center;font-size:1.1rem}.owner-crm-dashboard .metric-value{font-size:1.45rem;line-height:1;font-weight:700;color:#292b3a}.owner-crm-dashboard .metric-label{font-size:.72rem;color:var(--crm-muted);margin-top:.35rem}.owner-crm-dashboard .accent{color:var(--crm-accent)}.owner-crm-dashboard .bg-accent-soft{background:#f0ebf8;color:#8060bb}.owner-crm-dashboard .bg-green-soft{background:#e5f7ef;color:#38a778}.owner-crm-dashboard .bg-orange-soft{background:#fff1df;color:#e99635}.owner-crm-dashboard .bg-blue-soft{background:#e8f1ff;color:#4d80cf}.owner-crm-dashboard .mini-stat{padding:1rem}.owner-crm-dashboard .trend{height:118px;display:flex;align-items:flex-end;gap:.55rem}.owner-crm-dashboard .trend-item{flex:1;text-align:center}.owner-crm-dashboard .trend-bar{background:linear-gradient(180deg,#a888d5,#8160bd);border-radius:.3rem .3rem .12rem .12rem;min-height:4px}.owner-crm-dashboard .trend-label{font-size:.62rem;color:#9295a3;margin-top:.35rem}.owner-crm-dashboard .ring{width:106px;height:106px;border-radius:50%;display:grid;place-items:center;background:conic-gradient(var(--crm-accent) calc(var(--value)*1%),#eeeef3 0);position:relative}.owner-crm-dashboard .ring:after{content:"";position:absolute;width:78px;height:78px;background:#fff;border-radius:50%}.owner-crm-dashboard .ring strong{z-index:1;font-size:1.1rem}.owner-crm-dashboard .status-row+.status-row{margin-top:.7rem}.owner-crm-dashboard .status-label{font-size:.72rem}.owner-crm-dashboard .progress{height:.38rem;background:#eeeef3}.owner-crm-dashboard .progress-bar{background:var(--crm-accent)}.owner-crm-dashboard .lead-table th{font-size:.66rem;text-transform:uppercase;letter-spacing:.04em;color:#8d90a0;border-bottom-color:#eeeef3}.owner-crm-dashboard .lead-table td{font-size:.76rem;border-bottom-color:#f2f2f5;padding:.7rem .5rem}.owner-crm-dashboard .avatar-dot{width:2rem;height:2rem;border-radius:50%;display:grid;place-items:center;background:#f0ebf8;color:#795bb4;font-weight:700}.owner-crm-dashboard .quick-link{display:flex;align-items:center;gap:.7rem;padding:.62rem .72rem;border:1px solid #ececf2;border-radius:.5rem;text-decoration:none;color:#3d3f4e;font-size:.76rem;transition:.15s}.owner-crm-dashboard .quick-link:hover{border-color:#b59bd8;background:#faf8fd;color:#7254ad;transform:translateY(-1px)}@media(max-width:767px){.owner-crm-dashboard .trend{height:90px}}
.owner-crm-dashboard{--crm-accent:#08A873;--crm-ink:#082B54;--crm-muted:#64748B}.owner-crm-dashboard .bg-accent-soft{background:#e8f8f2;color:#07855c}.owner-crm-dashboard .trend-bar{background:linear-gradient(180deg,#0E8E8C,#08A873)}.owner-crm-dashboard .avatar-dot{background:#e8f8f2;color:#07855c}.owner-crm-dashboard .quick-link:hover{border-color:#75d5b4;background:#f2fcf8;color:#067452}
.owner-crm-dashboard .sales-chart{height:132px;display:flex;align-items:flex-end;gap:.65rem}.owner-crm-dashboard .sales-day{flex:1;text-align:center;min-width:0}.owner-crm-dashboard .sales-bars{height:94px;display:flex;align-items:flex-end;justify-content:center;gap:.22rem}.owner-crm-dashboard .sales-bar{width:min(18px,38%);border-radius:.28rem .28rem .08rem .08rem;min-height:5px}.owner-crm-dashboard .sales-leads{background:#bcebd9}.owner-crm-dashboard .sales-won{background:linear-gradient(180deg,#0e8e8c,#086d75)}.owner-crm-dashboard .sales-legend{width:.58rem;height:.58rem;border-radius:.18rem;display:inline-block}
.owner-crm-dashboard .message-chart{height:130px;display:flex;align-items:flex-end;gap:.55rem}.owner-crm-dashboard .message-day{flex:1;text-align:center}.owner-crm-dashboard .message-bars{height:96px;display:flex;gap:.18rem;align-items:flex-end;justify-content:center}.owner-crm-dashboard .message-bar{width:min(11px,28%);min-height:4px;border-radius:.25rem .25rem .08rem .08rem}.owner-crm-dashboard .message-in{background:#60a5fa}.owner-crm-dashboard .message-ai{background:#8b5cf6}.owner-crm-dashboard .message-human{background:#14b8a6}.owner-crm-dashboard .presence-dot{width:.55rem;height:.55rem;border-radius:50%;display:inline-block}.owner-crm-dashboard .schedule-prompt{max-width:310px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
</style>
@endpush

@section('content')
@php
    $walletBalance = (float) ($creditWallet->balance ?? 0);
    $trendMax = max(1, (int) $leadTrend->max('total'));
    $salesTrendMax = max(1, (int) $salesTrend->max(fn ($point) => max($point['leads'], $point['won'])));
    $messageTrendMax = max(1, (int) $messageTrend->max(fn ($point) => max($point['inbound'], $point['ai'], $point['human'])));
    $sourceMax = max(1, (int) $leadSourceBreakdown->max('total'));
@endphp
<div class="owner-crm-dashboard">
    <div class="crm-head d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
            <h1 class="crm-title">CRM Dashboard</h1>
            <div class="crm-subtitle">{{ $branchId ? 'Selected branch performance' : 'Complete business performance' }} · Updated {{ now()->format('d M, h:i A') }}</div>
        </div>
        <a href="{{ route('admin.leads.create-lead') }}" class="btn btn-sm btn-emerald px-3"><i class="bi bi-plus-lg me-1"></i> Add Lead</a>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-xl-3"><div class="crm-card mini-stat d-flex align-items-center gap-3"><div class="metric-icon bg-accent-soft"><i class="bi bi-people"></i></div><div><div class="metric-value">{{ number_format($totalCustomers) }}</div><div class="metric-label">Total customers</div></div></div></div>
        <div class="col-6 col-xl-3"><div class="crm-card mini-stat d-flex align-items-center gap-3"><div class="metric-icon bg-blue-soft"><i class="bi bi-funnel"></i></div><div><div class="metric-value">{{ number_format($pipelineLeads) }}</div><div class="metric-label">Pipeline leads</div></div></div></div>
        <div class="col-6 col-xl-3"><div class="crm-card mini-stat d-flex align-items-center gap-3"><div class="metric-icon bg-orange-soft"><i class="bi bi-fire"></i></div><div><div class="metric-value">{{ number_format($hotLeads) }}</div><div class="metric-label">Hot Leads</div></div></div></div>
        <div class="col-6 col-xl-3"><div class="crm-card mini-stat d-flex align-items-center gap-3"><div class="metric-icon bg-green-soft"><i class="bi bi-trophy"></i></div><div><div class="metric-value">{{ number_format($wonLeads) }}</div><div class="metric-label">Won leads</div></div></div></div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-xl-3"><a href="{{ route('admin.team-access.employee-list') }}" class="text-decoration-none"><div class="crm-card mini-stat d-flex align-items-center gap-3"><div class="metric-icon bg-green-soft"><i class="bi bi-person-check"></i></div><div><div class="metric-value">{{ number_format($employeesLoggedInToday) }}</div><div class="metric-label">Employees logged in today</div></div></div></a></div>
        <div class="col-6 col-xl-3"><a href="{{ route('admin.team-access.employee-list') }}" class="text-decoration-none"><div class="crm-card mini-stat d-flex align-items-center gap-3"><div class="metric-icon bg-orange-soft"><i class="bi bi-person-x"></i></div><div><div class="metric-value">{{ number_format($employeesNotLoggedInToday) }}</div><div class="metric-label">Not logged in today</div></div></div></a></div>
        <div class="col-6 col-xl-3"><a href="/admin/whatsapp/whatsapp-inbox" class="text-decoration-none"><div class="crm-card mini-stat d-flex align-items-center gap-3"><div class="metric-icon bg-accent-soft"><i class="bi bi-robot"></i></div><div><div class="metric-value">{{ number_format($whatsappAiRepliesToday) }}</div><div class="metric-label">AI replies today</div></div></div></a></div>
        <div class="col-6 col-xl-3"><div class="crm-card mini-stat d-flex align-items-center gap-3"><div class="metric-icon bg-blue-soft"><i class="bi bi-currency-rupee"></i></div><div><div class="metric-value">₹{{ number_format($customerRevenueMinor / 100, 0) }}</div><div class="metric-label">Completed service revenue</div></div></div></div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-xl-6"><div class="crm-card">
            <div class="crm-card-head"><h2 class="crm-card-title">Customer Overview</h2><span class="crm-subtitle">Last 7 days</span></div>
            <div class="crm-body"><div class="row align-items-end"><div class="col-4 border-end"><div class="metric-label mb-1">Customers</div><div class="metric-value">{{ number_format($totalCustomers) }}</div><div class="metric-label mt-3">WhatsApp chats</div><div class="fw-bold">{{ number_format($whatsappConversations) }}</div><div class="metric-label mt-3">AI wallet</div><div class="fw-bold">{{ number_format($walletBalance, 0) }} credits</div></div><div class="col-8"><div class="trend">@if(!$leadTrend->sum("total"))<span class="dn-chart-empty">No new leads in the last 7 days</span>@endif @foreach($leadTrend as $point)<div class="trend-item"><div class="trend-bar" style="height:{{ max(0, round(($point['total'] / $trendMax) * 100)) }}px" title="{{ $point['total'] }} {{ \Illuminate\Support\Str::plural('lead', $point['total']) }}"></div><div class="trend-label">{{ $point['label'] }}</div></div>@endforeach</div></div></div></div>
        </div></div>
        <div class="col-md-6 col-xl-3"><div class="crm-card">
            <div class="crm-card-head"><h2 class="crm-card-title">Lead Management</h2><i class="bi bi-three-dots accent"></i></div>
            <div class="crm-body d-flex flex-column align-items-center"><div class="ring mb-3" style="--value:{{ $assignmentRate }}"><strong>{{ $assignmentRate }}%</strong></div><div class="crm-subtitle text-center">Leads assigned to a team member</div><div class="d-flex justify-content-between w-100 mt-3"><span class="crm-subtitle">Assigned</span><strong>{{ number_format(max(0,$totalLeads-$unassignedLeads)) }}</strong></div><div class="d-flex justify-content-between w-100 mt-2"><span class="crm-subtitle">Unassigned</span><strong class="text-warning">{{ number_format($unassignedLeads) }}</strong></div></div>
        </div></div>
        <div class="col-md-6 col-xl-3"><div class="crm-card">
            <div class="crm-card-head"><h2 class="crm-card-title">Conversion</h2><span class="badge bg-green-soft">{{ $conversionRate }}%</span></div>
            <div class="crm-body"><div class="metric-value">{{ number_format($wonLeads) }}</div><div class="metric-label mb-3">successfully closed leads</div><div class="progress mb-2"><div class="progress-bar" style="width:{{ min(100,$conversionRate) }}%"></div></div><div class="crm-subtitle">Won from {{ number_format($totalLeads) }} total {{ \Illuminate\Support\Str::plural('lead', $totalLeads) }}</div><hr><div class="d-flex justify-content-between"><span class="crm-subtitle">Open conversations</span><strong>{{ number_format($whatsappOpenConversations) }}</strong></div></div>
        </div></div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-xl-8"><div class="crm-card">
            <div class="crm-card-head"><div><h2 class="crm-card-title">Sales Analytics</h2><div class="crm-subtitle">New leads and won conversions · Last 7 days</div></div><div class="d-flex gap-3 crm-subtitle"><span><i class="sales-legend sales-leads me-1"></i>Leads</span><span><i class="sales-legend sales-won me-1"></i>Won</span></div></div>
            <div class="crm-body"><div class="sales-chart">@if(!$salesTrend->sum("leads") && !$salesTrend->sum("won"))<span class="dn-chart-empty">No lead or conversion activity in the last 7 days</span>@endif @foreach($salesTrend as $point)<div class="sales-day"><div class="sales-bars"><div class="sales-bar sales-leads" style="height:{{ max(0,round(($point['leads']/$salesTrendMax)*88)) }}px" title="{{ $point['leads'] }} new {{ \Illuminate\Support\Str::plural('lead', $point['leads']) }}"></div><div class="sales-bar sales-won" style="height:{{ max(0,round(($point['won']/$salesTrendMax)*88)) }}px" title="{{ $point['won'] }} won"></div></div><div class="trend-label">{{ $point['label'] }}</div></div>@endforeach</div></div>
        </div></div>
        <div class="col-xl-4"><div class="crm-card">
            <div class="crm-card-head"><h2 class="crm-card-title">Conversations</h2><i class="bi bi-chat-dots accent"></i></div>
            <div class="crm-body"><div class="d-flex align-items-center gap-3"><div class="metric-icon bg-accent-soft"><i class="bi bi-whatsapp"></i></div><div><div class="metric-value">{{ number_format($whatsappConversations) }}</div><div class="metric-label">Customer conversations in this scope</div></div></div><p class="crm-subtitle mt-3 mb-3">Dhanode stays chat-first: review customer context, pending replies, and AI-assisted conversations from one inbox.</p><a class="quick-link" href="/admin/whatsapp/whatsapp-inbox"><i class="bi bi-arrow-up-right-circle accent"></i> Open conversation inbox</a></div>
        </div></div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-xl-5"><div class="crm-card">
            <div class="crm-card-head"><div><h2 class="crm-card-title">Team Attendance Today</h2><div class="crm-subtitle">{{ $employeesOnlineNow }} online now · {{ $employeesLoggedInToday }} logged in</div></div><a href="{{ route('admin.team-access.employee-list') }}" class="small text-decoration-none accent">View team</a></div>
            <div class="crm-body">
                <div class="row g-2 mb-3"><div class="col-4"><div class="p-2 rounded bg-green-soft text-center"><strong class="d-block fs-5">{{ $employeesLoggedInToday }}</strong><span class="small">Logged in</span></div></div><div class="col-4"><div class="p-2 rounded bg-orange-soft text-center"><strong class="d-block fs-5">{{ $employeesNotLoggedInToday }}</strong><span class="small">Not logged</span></div></div><div class="col-4"><div class="p-2 rounded bg-blue-soft text-center"><strong class="d-block fs-5">{{ $employeesOnlineNow }}</strong><span class="small">Online</span></div></div></div>
                @forelse($attendanceMembers->sortByDesc('last_login_at')->take(6) as $member)
                    @php $loggedToday = $member->last_login_at && substr((string)$member->last_login_at,0,10) === today()->toDateString(); @endphp
                    <div class="d-flex align-items-center justify-content-between py-2 border-top"><div><span class="presence-dot me-2 {{ $onlineEmployeeIds->contains($member->id) ? 'bg-success' : 'bg-secondary' }}"></span><strong class="small">{{ $member->name }}</strong><div class="crm-subtitle ms-3">{{ $member->role_name }}</div></div><span class="badge {{ $loggedToday ? 'bg-green-soft' : 'bg-orange-soft' }}">{{ $loggedToday ? 'Logged in' : 'Not logged' }}</span></div>
                @empty <div class="crm-subtitle">No active employees in this scope.</div> @endforelse
            </div>
        </div></div>
        <div class="col-xl-7"><div class="crm-card">
            <div class="crm-card-head"><div><h2 class="crm-card-title">WhatsApp Reply Analytics</h2><div class="crm-subtitle">Inbound, AI and employee replies · Last 7 days</div></div><a href="/admin/whatsapp/whatsapp-inbox" class="small text-decoration-none accent">Open inbox</a></div>
            <div class="crm-body"><div class="row g-2 mb-3"><div class="col"><div class="metric-label">Inbound today</div><strong>{{ $whatsappInboundToday }}</strong></div><div class="col"><div class="metric-label">AI replies</div><strong class="text-primary">{{ $whatsappAiRepliesToday }}</strong></div><div class="col"><div class="metric-label">Human replies</div><strong class="text-success">{{ $whatsappHumanRepliesToday }}</strong></div><div class="col"><div class="metric-label">Open chats</div><strong>{{ $whatsappOpenConversations }}</strong></div></div><div class="message-chart">@if(!$messageTrend->sum("inbound") && !$messageTrend->sum("ai") && !$messageTrend->sum("human"))<span class="dn-chart-empty">No message activity in the last 7 days</span>@endif @foreach($messageTrend as $point)<div class="message-day"><div class="message-bars"><div class="message-bar message-in" style="height:{{ max(0,round(($point['inbound']/$messageTrendMax)*92)) }}px" title="{{ $point['inbound'] }} inbound"></div><div class="message-bar message-ai" style="height:{{ max(0,round(($point['ai']/$messageTrendMax)*92)) }}px" title="{{ $point['ai'] }} AI replies"></div><div class="message-bar message-human" style="height:{{ max(0,round(($point['human']/$messageTrendMax)*92)) }}px" title="{{ $point['human'] }} human replies"></div></div><div class="trend-label">{{ $point['label'] }}</div></div>@endforeach</div><div class="d-flex justify-content-center gap-3 crm-subtitle mt-2"><span><i class="sales-legend message-in me-1"></i>Inbound</span><span><i class="sales-legend message-ai me-1"></i>AI</span><span><i class="sales-legend message-human me-1"></i>Human</span></div></div>
        </div></div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-xl-8"><div class="crm-card">
            <div class="crm-card-head"><div><h2 class="crm-card-title">Image Generation Schedule</h2><div class="crm-subtitle">{{ $scheduledImageSummary['upcoming'] }} upcoming · {{ $scheduledImageSummary['processing'] }} processing · {{ $scheduledImageSummary['completed_today'] }} completed today</div></div><a href="{{ route('admin.ai-content.image-generation') }}" class="small text-decoration-none accent">Open image studio</a></div>
            <div class="crm-body pt-2"><div class="table-responsive"><table class="table lead-table align-middle mb-0"><thead><tr><th>Scheduled time</th><th>Creative brief</th><th>Status</th></tr></thead><tbody>@forelse($scheduledImages as $job)<tr><td>{{ $job->scheduled_at ? \Illuminate\Support\Carbon::parse($job->scheduled_at)->timezone(config('app.timezone'))->format('d M, h:i A') : 'Not set' }}</td><td><div class="schedule-prompt">{{ $job->prompt }}</div></td><td><x-status-badge :status="$job->status ?: 'pending'" /></td></tr>@empty<tr><td colspan="3" class="text-center text-muted py-4">No scheduled image generations yet.</td></tr>@endforelse</tbody></table></div></div>
        </div></div>
        <div class="col-xl-4"><div class="crm-card">
            <div class="crm-card-head"><h2 class="crm-card-title">Lead Sources</h2><a href="{{ route('admin.leads.lead-list') }}" class="small text-decoration-none accent">View leads</a></div>
            <div class="crm-body">@forelse($leadSourceBreakdown as $source)<div class="status-row"><div class="d-flex justify-content-between status-label"><span>{{ $source->label }}</span><strong>{{ $source->total }}</strong></div><div class="progress mt-1"><div class="progress-bar" style="width:{{ round(($source->total/$sourceMax)*100) }}%"></div></div></div>@empty<div class="crm-subtitle">No lead source data available.</div>@endforelse</div>
        </div></div>
    </div>

    <div class="row g-3">
        <div class="col-xl-7"><div class="crm-card">
            <div class="crm-card-head"><h2 class="crm-card-title">Recent Pipeline Leads</h2><a href="{{ route('admin.leads.lead-list') }}" class="small text-decoration-none accent">View all <i class="bi bi-arrow-right"></i></a></div>
            <div class="crm-body pt-2"><div class="table-responsive"><table class="table lead-table align-middle mb-0"><thead><tr><th>Customer</th><th>Status</th><th>AI score</th><th>Owner</th></tr></thead><tbody>
            @forelse($recentLeads as $lead)<tr><td><div class="d-flex align-items-center gap-2"><div class="avatar-dot">{{ strtoupper(substr($lead->first_name ?: 'L',0,1)) }}</div><div><a class="fw-semibold text-dark text-decoration-none" href="{{ route('admin.leads.lead-details',$lead->id) }}">{{ trim($lead->first_name.' '.$lead->last_name) ?: 'Unnamed lead' }}</a><div class="crm-subtitle">{{ $lead->mobile ?: ($lead->email ?: 'No contact') }}</div></div></div></td><td><x-status-badge :status="$lead->status_code ?? 'new'" /></td><td><strong>{{ round((float)($lead->ai_score ?? 0)) }}</strong></td><td>{{ $lead->assignee_name ?: 'Unassigned' }}</td></tr>
            @empty<tr><td colspan="4" class="text-center text-muted py-4">No leads in the selected scope.</td></tr>@endforelse
            </tbody></table></div></div>
        </div></div>
        <div class="col-md-6 col-xl-3"><div class="crm-card">
            <div class="crm-card-head"><h2 class="crm-card-title">Pipeline Breakdown</h2><i class="bi bi-bar-chart accent"></i></div>
            <div class="crm-body">@forelse($leadStatusBreakdown as $status)<div class="status-row"><div class="d-flex justify-content-between status-label"><span>{{ $status->label }}</span><strong>{{ $status->total }}</strong></div><div class="progress mt-1"><div class="progress-bar" style="width:{{ $totalLeads ? round(($status->total/$totalLeads)*100) : 0 }}%"></div></div></div>@empty<div class="crm-subtitle">No pipeline data available.</div>@endforelse</div>
        </div></div>
        <div class="col-md-6 col-xl-2"><div class="crm-card">
            <div class="crm-card-head"><h2 class="crm-card-title">Quick Actions</h2></div>
            <div class="crm-body d-grid gap-2"><a class="quick-link" href="{{ route('admin.leads.create-lead') }}"><i class="bi bi-person-plus accent"></i> New lead</a><a class="quick-link" href="/admin/whatsapp/whatsapp-inbox"><i class="bi bi-whatsapp text-success"></i> Inbox</a><a class="quick-link" href="/admin/ai-content/prompt-studio"><i class="bi bi-stars text-warning"></i> AI studio</a><a class="quick-link" href="/admin/customers/customer-list"><i class="bi bi-people text-primary"></i> Customers</a></div>
        </div></div>
    </div>
    @include('admin.dashboard.partials.workspace-activity')
</div>
@endsection
