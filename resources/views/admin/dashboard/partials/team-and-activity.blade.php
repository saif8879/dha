@php
    $messageTrendMax = max(1, (int) $messageTrend->max(fn ($point) => max($point['inbound'], $point['ai'], $point['human'])));
    $sourceMax = max(1, (int) $leadSourceBreakdown->max('total'));
    $plural = fn (string $word, int $count) => \Illuminate\Support\Str::plural($word, $count);
@endphp
<div class="row g-3 mb-3">
    <div class="col-xl-5"><section class="crm-card">
        {{-- This card is about staff only. The owner is never counted, and the card says so. --}}
        <div class="crm-card-head"><div><h2 class="crm-card-title">Employee Attendance Today</h2><div class="crm-subtitle">{{ $employeesOnlineNow }} {{ $plural('employee', $employeesOnlineNow) }} online now · {{ $employeesLoggedInToday }} logged in today · Owner not counted</div></div><a href="{{ route('admin.team-access.employee-list') }}" class="dash-link">View team</a></div>
        <div class="crm-body">
            <div class="dash-counts">
                <div class="is-good"><strong>{{ $employeesLoggedInToday }}</strong><span>Logged in</span></div>
                <div class="is-warm"><strong>{{ $employeesNotLoggedInToday }}</strong><span>Not logged</span></div>
                <div><strong>{{ $employeesOnlineNow }}</strong><span>Online</span></div>
            </div>
            @forelse($attendanceMembers->sortByDesc('last_login_at')->take(6) as $member)
                @php($loggedToday = $member->last_login_at && substr((string) $member->last_login_at, 0, 10) === today()->toDateString())
                <div class="dash-member"><span class="presence-dot {{ $onlineEmployeeIds->contains($member->id) ? 'is-online' : '' }}" title="{{ $onlineEmployeeIds->contains($member->id) ? 'Online' : 'Offline' }}"></span><div><strong>{{ $member->name }}</strong><div class="crm-subtitle">{{ $member->role_name }}</div></div><span class="dash-chip {{ $loggedToday ? 'is-good' : 'is-warm' }}">{{ $loggedToday ? 'Logged in' : 'Not logged' }}</span></div>
            @empty <div class="crm-subtitle">No employees yet. Add your team to see who is working today.</div> @endforelse
        </div>
    </section></div>
    <div class="col-xl-7"><section class="crm-card">
        <div class="crm-card-head"><div><h2 class="crm-card-title">WhatsApp Reply Analytics</h2><div class="crm-subtitle">Inbound, AI and employee replies · Last 7 days</div></div><a href="{{ route('admin.whatsapp.whatsapp-inbox') }}" class="dash-link">Open inbox</a></div>
        <div class="crm-body">
            <div class="dash-counts is-plain">
                <div><span>Inbound today</span><strong>{{ $whatsappInboundToday }}</strong></div><div><span>AI replies</span><strong>{{ $whatsappAiRepliesToday }}</strong></div>
                <div><span>Human replies</span><strong>{{ $whatsappHumanRepliesToday }}</strong></div><div><span>Open chats</span><strong>{{ $whatsappOpenConversations }}</strong></div>
            </div>
            <div class="message-chart">
                @if(!$messageTrend->sum('inbound') && !$messageTrend->sum('ai') && !$messageTrend->sum('human'))<span class="dn-chart-empty">No message activity in the last 7 days</span>@endif
                @foreach($messageTrend as $point)
                    <div class="message-day" title="{{ $point['label'] }}: {{ $point['inbound'] }} inbound, {{ $point['ai'] }} AI, {{ $point['human'] }} human">
                        <div class="message-bars">@foreach(['inbound' => 'message-in', 'ai' => 'message-ai', 'human' => 'message-human'] as $key => $class)<div class="message-bar {{ $class }}" style="height:{{ round($point[$key] / $messageTrendMax * 92) }}px"></div>@endforeach</div>
                        <div class="trend-label">{{ $point['label'] }}</div>
                    </div>
                @endforeach
            </div>
            <div class="dash-legend justify-content-center mt-2"><span><i class="dash-dot message-in"></i>Inbound</span><span><i class="dash-dot message-ai"></i>AI</span><span><i class="dash-dot message-human"></i>Human</span></div>
        </div>
    </section></div>
</div>

<div class="row g-3 mb-3">
    <div class="col-xl-8"><section class="crm-card">
        <div class="crm-card-head"><div><h2 class="crm-card-title">Image Generation Schedule</h2><div class="crm-subtitle">{{ $scheduledImageSummary['upcoming'] }} upcoming · {{ $scheduledImageSummary['processing'] }} processing · {{ $scheduledImageSummary['completed_today'] }} completed today</div></div><a href="{{ route('admin.ai-content.image-generation') }}" class="dash-link">Open image studio</a></div>
        <div class="crm-body pt-2"><div class="table-responsive" tabindex="0"><table class="table lead-table align-middle mb-0"><thead><tr><th>Scheduled time</th><th>Creative brief</th><th>Status</th></tr></thead><tbody>
            @forelse($scheduledImages as $job)<tr><td>{{ \App\Support\IndiaTime::show($job->scheduled_at, 'Not set', 'd M, h:i A') }}</td><td><div class="schedule-prompt">{{ $job->prompt }}</div></td><td><x-status-badge :status="$job->status ?: 'pending'" /></td></tr>
            @empty<tr><td colspan="3" class="text-center text-muted py-4">No scheduled image generations yet.</td></tr>@endforelse
        </tbody></table></div></div>
    </section></div>
    <div class="col-xl-4"><section class="crm-card">
        <div class="crm-card-head"><h2 class="crm-card-title">Lead Sources</h2><a href="{{ route('admin.leads.lead-list') }}" class="dash-link">View leads</a></div>
        <div class="crm-body">@forelse($leadSourceBreakdown as $source)<div class="status-row"><div class="status-label"><span>{{ $source->label }}</span><strong>{{ $source->total }}</strong></div><div class="dash-progress is-thin"><span style="width:{{ round($source->total / $sourceMax * 100) }}%"></span></div></div>@empty<div class="crm-subtitle">No lead source data available.</div>@endforelse</div>
    </section></div>
</div>

<div class="row g-3">
    <div class="col-xl-6"><section class="crm-card">
        <div class="crm-card-head"><h2 class="crm-card-title">Recent Pipeline Leads</h2><a href="{{ route('admin.leads.lead-list') }}" class="dash-link">View all</a></div>
        <div class="crm-body pt-2"><div class="table-responsive" tabindex="0"><table class="table lead-table align-middle mb-0"><thead><tr><th>Customer</th><th>Status</th><th>AI score</th><th>Owner</th></tr></thead><tbody>
            @forelse($recentLeads as $lead)<tr><td><div class="d-flex align-items-center gap-2"><div class="avatar-dot">{{ mb_strtoupper(mb_substr($lead->first_name ?: 'L', 0, 1)) }}</div><div><a class="dash-lead-name" href="{{ route('admin.leads.lead-details', $lead->id) }}">{{ trim($lead->first_name.' '.$lead->last_name) ?: 'Unnamed lead' }}</a><div class="crm-subtitle">{{ $lead->mobile ?: ($lead->email ?: 'No contact') }}</div></div></div></td><td><x-status-badge :status="$lead->status_code ?? 'new'" /></td><td><strong>{{ round((float) ($lead->ai_score ?? 0)) }}</strong></td><td>{{ $lead->assignee_name ?: 'Unassigned' }}</td></tr>
            @empty<tr><td colspan="4" class="text-center text-muted py-4">No open leads right now.</td></tr>@endforelse
        </tbody></table></div></div>
    </section></div>
    <div class="col-md-6 col-xl-3"><section class="crm-card">
        <div class="crm-card-head"><h2 class="crm-card-title">Pipeline Breakdown</h2></div>
        <div class="crm-body">@forelse($leadStatusBreakdown as $status)<div class="status-row"><div class="status-label"><span>{{ $status->label }}</span><strong>{{ $status->total }}</strong></div><div class="dash-progress is-thin"><span style="width:{{ $totalLeads ? round($status->total / $totalLeads * 100) : 0 }}%"></span></div></div>@empty<div class="crm-subtitle">No pipeline data available.</div>@endforelse</div>
    </section></div>
    <div class="col-md-6 col-xl-3"><section class="crm-card">
        <div class="crm-card-head"><h2 class="crm-card-title">Quick Actions</h2></div>
        <div class="crm-body d-grid gap-2">
            <a class="quick-link" href="{{ route('admin.leads.create-lead') }}"><x-lucide name="user-plus" size="18" /> New lead</a>
            <a class="quick-link" href="{{ route('admin.whatsapp.whatsapp-inbox') }}"><x-lucide name="inbox" size="18" /> Inbox</a>
            <a class="quick-link" href="/admin/ai-content/prompt-studio"><x-lucide name="wand-sparkles" size="18" /> AI studio</a>
            <a class="quick-link" href="{{ route('admin.customers.customer-list') }}"><x-lucide name="users" size="18" /> Customers</a>
        </div>
    </section></div>
</div>
