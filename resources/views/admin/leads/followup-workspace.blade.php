@extends('layouts.admin')
@section('content')
<x-page-header title="Lead Follow-ups" subtitle="Plan the next action. Keep every commitment." :breadcrumbs="['Leads'=>'/admin/leads/lead-list','Follow-ups'=>'#']">
<x-slot:actions><a href="{{ route('admin.leads.lead-list') }}" class="btn btn-outline-primary btn-sm">Select a lead to schedule</a></x-slot:actions>
</x-page-header>
@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
<div class="alert alert-primary py-2 small">Internal employee reminders only — no automatic customer messages. All times in IST (Asia/Kolkata).</div>
<div class="row g-2 mb-3">
@foreach(['today'=>'Today','upcoming'=>'Upcoming','overdue'=>'Overdue','history'=>'History'] as $key=>$label)
<div class="col-6 col-lg-3"><a class="card card-custom p-3 text-decoration-none {{ $tab===$key?'border-primary':'' }}" href="{{ request()->fullUrlWithQuery(['tab'=>$key,'page'=>1]) }}"><span class="{{ $key==='overdue'?'text-danger':'text-primary' }} fs-4 fw-bold">{{ $counts[$key] }}</span><span class="text-dark">{{ $label }}</span></a></div>
@endforeach
</div>
@if($lead_closed)
<div class="alert alert-secondary"><i class="bi bi-lock me-1"></i>This lead is closed, so new follow-ups cannot be scheduled. Its history is below.</div>
@elseif($lead && $can_schedule)
<div class="card card-custom p-3 mb-3">
<h5 class="mb-1">Schedule Follow-up</h5><p class="text-muted">{{ trim($lead->first_name.' '.$lead->last_name) }}</p>
<form method="POST" action="{{ route('admin.leads.followups.store',$lead->public_id) }}" class="row g-3">@csrf
<input type="hidden" name="request_key" value="{{ old('request_key',(string)\Illuminate\Support\Str::uuid()) }}">
<div class="col-md-4"><label class="form-label" for="followup-type">What needs to be done?</label><select id="followup-type" class="form-select" name="followup_type">@foreach(['call'=>'Call','whatsapp'=>'WhatsApp','meeting'=>'Meeting'] as $value=>$label)<option value="{{ $value }}" @selected(old('followup_type')===$value)>{{ $label }}</option>@endforeach</select></div>
<div class="col-md-4"><label class="form-label" for="followup-at">Date and time (IST)</label><input id="followup-at" type="datetime-local" class="form-control" name="scheduled_at" value="{{ old('scheduled_at') }}" required></div>
<div class="col-md-4"><label class="form-label" for="followup-owner">Responsible employee</label><select id="followup-owner" class="form-select" name="assigned_to" required>@foreach($employees as $e)<option value="{{ $e['id'] }}" @selected((int)old('assigned_to',$lead->assigned_to??auth()->id())===$e['id'])>{{ $e['name'] }}</option>@endforeach</select></div>
<div class="col-md-8"><label class="form-label" for="followup-note">Short note</label><input id="followup-note" class="form-control" name="notes" maxlength="2000" placeholder="Confirm quantity before sending quotation" value="{{ old('notes') }}"></div>
<div class="col-md-4"><label class="form-label" for="followup-reminder">Remind employee</label><select id="followup-reminder" class="form-select" name="reminder_minutes">@foreach([5,15,30,60] as $m)<option value="{{ $m }}" @selected((int)old('reminder_minutes',15)===$m)>{{ $m }} minutes before</option>@endforeach</select></div>
<div class="col-12"><button class="btn btn-primary" @disabled(!$employees)>Schedule Follow-up</button></div>
</form></div>
@endif
<div class="d-flex justify-content-between mb-2"><h5 class="mb-0">{{ ucfirst($tab) }} follow-ups</h5>@if($lead)<a href="{{ route('admin.leads.follow-up-calendar') }}">All my follow-ups</a>@endif</div>
@forelse($items as $f)
<div class="card card-custom p-3 mb-2">
<div class="d-flex justify-content-between gap-2"><h6 class="mb-1">{{ ucfirst($f->followup_type) }} · {{ $f->lead_name }}</h6><span class="badge {{ $f->display_status==='overdue'?'bg-danger':($f->status==='completed'?'bg-success':($f->status==='cancelled'?'bg-secondary':'bg-primary')) }}">{{ ucfirst($f->display_status) }}</span></div>
<div class="small text-muted">{{ \Carbon\Carbon::parse($f->scheduled_at)->timezone('Asia/Kolkata')->format('d M Y, h:i A') }} IST · {{ $f->assigned_name }}</div>
@if($f->notes)<p class="mt-2 mb-1">{{ $f->notes }}</p>@endif
@if($f->result_note)<p class="mb-1"><strong>Result:</strong> {{ $f->result_note }}</p>@endif
@if($f->rescheduled_from_id)<div class="small text-muted">Rescheduled from follow-up #{{ $f->rescheduled_from_id }}. Previous schedule preserved.</div>@endif
@if($f->completed_at)<div class="small text-success">Completed {{ \Carbon\Carbon::parse($f->completed_at)->timezone('Asia/Kolkata')->format('d M Y, h:i A') }} IST</div>@endif
@if($f->can_act)
<details class="mt-2"><summary class="text-primary fw-semibold">Done, reschedule or cancel</summary>
<form method="POST" action="{{ route('admin.leads.followups.update',$f->id) }}" class="row g-2 mt-1">@csrf
<div class="col-md-6"><label class="form-label small">Short result or reason</label><input name="result_note" class="form-control" required maxlength="2000" placeholder="Interested; send quotation"></div>
<div class="col-md-4"><label class="form-label small">New date and time (only for reschedule)</label><input name="scheduled_at" type="datetime-local" class="form-control"></div>
<div class="col-12 d-flex gap-2"><button class="btn btn-primary btn-sm" name="action" value="done">Mark done</button><button class="btn btn-outline-primary btn-sm" name="action" value="reschedule">Reschedule</button><button class="btn btn-outline-danger btn-sm" name="action" value="cancel">Cancel follow-up</button></div>
</form></details>
@endif
</div>
@empty<div class="card card-custom p-4 text-center text-muted">{{ ['today' => 'No follow-ups are due today.', 'upcoming' => 'No upcoming follow-ups.', 'overdue' => 'No overdue follow-ups.', 'history' => 'No completed or cancelled follow-ups yet.'][$tab] ?? 'No follow-ups yet.' }}{{ $lead ? '' : ' Schedule your next action from a lead.' }}</div>@endforelse
{{ $items->links() }}
@endsection
