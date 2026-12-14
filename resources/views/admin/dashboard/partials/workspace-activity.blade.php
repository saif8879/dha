<div class="row g-3 mt-1">
    <div class="col-xl-6"><section class="crm-card h-100">
        <div class="crm-card-head d-flex justify-content-between"><h2 class="crm-card-title">Follow-up Tasks</h2><a href="{{ route('admin.leads.lead-list') }}" class="dash-link">View leads</a></div>
        <div class="crm-body">
            @forelse($upcomingFollowups as $task)
                <a href="{{ route('admin.leads.lead-details', $task->lead_id) }}" class="d-flex gap-3 py-3 border-bottom text-decoration-none text-reset">
                    <x-lucide name="calendar-check" class="text-primary mt-1" />
                    <div class="flex-grow-1"><strong>{{ trim($task->first_name.' '.$task->last_name) ?: 'Lead follow-up' }}</strong><p class="small text-muted mb-1">{{ $task->notes ?: ucfirst($task->followup_type).' follow-up' }}</p><span class="small {{ $task->scheduled_at && \Illuminate\Support\Carbon::parse($task->scheduled_at)->isPast() ? 'text-danger' : 'text-muted' }}">{{ $task->scheduled_at ? \Illuminate\Support\Carbon::parse($task->scheduled_at)->timezone('Asia/Kolkata')->format('d M Y, h:i A').' IST' : 'Time not set' }}</span></div>
                    <x-lucide name="arrow-up-right" size="18" class="text-muted" />
                </a>
            @empty
                <div class="text-center py-4 text-muted"><x-lucide name="calendar-check" size="28" class="d-block mx-auto mb-2" />No pending follow-ups in this scope.</div>
            @endforelse
        </div>
    </section></div>
    <div class="col-xl-6"><section class="crm-card h-100">
        <div class="crm-card-head"><h2 class="crm-card-title">Recent Activity</h2></div>
        <div class="crm-body">
            @forelse($recentActivity as $activity)
                <div class="d-flex gap-3 py-3 border-bottom"><x-lucide name="clock" class="text-primary mt-1" /><div><strong>@if($activity->url)<a class="text-reset text-decoration-none" href="{{ $activity->url }}">{{ $activity->title }}</a>@else{{ $activity->title }}@endif</strong><div class="small text-muted">{{ $activity->actor ? $activity->actor.' · ' : '' }}{{ $activity->created_at ? \Illuminate\Support\Carbon::parse($activity->created_at)->timezone('Asia/Kolkata')->format('d M Y, h:i A').' IST' : 'Time unavailable' }}</div></div></div>
            @empty
                <div class="text-center py-4 text-muted"><x-lucide name="activity" size="28" class="d-block mx-auto mb-2" />No recorded activity in this scope.</div>
            @endforelse
        </div>
    </section></div>
</div>
