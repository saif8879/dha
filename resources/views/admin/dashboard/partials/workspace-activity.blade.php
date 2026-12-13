<div class="row g-3 mt-1">
    <div class="col-xl-6"><section class="crm-card h-100">
        <div class="crm-card-head d-flex justify-content-between"><h2 class="crm-card-title">Follow-up Tasks</h2><a href="{{ route('admin.leads.lead-list') }}" class="small">View leads →</a></div>
        <div class="crm-body">
            @forelse($upcomingFollowups as $task)
                <a href="{{ route('admin.leads.lead-details', $task->lead_id) }}" class="d-flex gap-3 py-3 border-bottom text-decoration-none text-reset">
                    <i class="bi bi-calendar-check text-primary fs-5"></i>
                    <div class="flex-grow-1"><strong>{{ trim($task->first_name.' '.$task->last_name) ?: 'Lead follow-up' }}</strong><p class="small text-muted mb-1">{{ $task->notes ?: ucfirst($task->followup_type).' follow-up' }}</p><span class="small {{ $task->scheduled_at && \Illuminate\Support\Carbon::parse($task->scheduled_at)->isPast() ? 'text-danger' : 'text-muted' }}">{{ $task->scheduled_at ? \Illuminate\Support\Carbon::parse($task->scheduled_at)->timezone('Asia/Kolkata')->format('d M Y, h:i A').' IST' : 'Time not set' }}</span></div>
                    <i class="bi bi-arrow-up-right text-muted"></i>
                </a>
            @empty
                <div class="text-center py-4 text-muted"><i class="bi bi-calendar2-check fs-3 d-block mb-2"></i>No pending follow-ups in this scope.</div>
            @endforelse
        </div>
    </section></div>
    <div class="col-xl-6"><section class="crm-card h-100">
        <div class="crm-card-head"><h2 class="crm-card-title">Recent Activity</h2></div>
        <div class="crm-body">
            @forelse($recentActivity as $activity)
                <div class="d-flex gap-3 py-3 border-bottom"><i class="bi bi-clock-history text-primary fs-5"></i><div><strong>@if($activity->url)<a class="text-reset text-decoration-none" href="{{ $activity->url }}">{{ $activity->title }}</a>@else{{ $activity->title }}@endif</strong><div class="small text-muted">{{ $activity->actor ? $activity->actor.' · ' : '' }}{{ $activity->created_at ? \Illuminate\Support\Carbon::parse($activity->created_at)->timezone('Asia/Kolkata')->format('d M Y, h:i A').' IST' : 'Time unavailable' }}</div></div></div>
            @empty
                <div class="text-center py-4 text-muted"><i class="bi bi-activity fs-3 d-block mb-2"></i>No recorded activity in this scope.</div>
            @endforelse
        </div>
    </section></div>
</div>
