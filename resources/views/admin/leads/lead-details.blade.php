@extends('layouts.admin')
@section('content')
@php($name=trim($lead->first_name.' '.$lead->last_name))
<x-page-header title="Lead Details" :subtitle="$lead->public_id" :breadcrumbs="['Dashboard'=>'/admin/dashboard/owner-dashboard','Leads'=>'/admin/leads/lead-list',$name=>'#']">
<x-slot:actions>@unless($terminal)<a href="{{ route('admin.leads.edit-lead',$lead->id) }}" class="btn btn-outline-navy btn-sm"><i class="bi bi-pencil me-1"></i>Edit</a>@endunless</x-slot:actions>
</x-page-header>
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
@if(!empty($possibleDuplicates))
<div class="card card-custom border-warning mb-4 overflow-hidden">
<div class="p-3 p-md-4 bg-warning bg-opacity-10 border-bottom border-warning"><div class="d-flex gap-3 align-items-start"><div class="rounded-circle bg-warning text-dark d-flex align-items-center justify-content-center flex-shrink-0" style="width:42px;height:42px"><i class="bi bi-people-fill"></i></div><div><h5 class="mb-1">Possible duplicate</h5><div class="text-muted">The lead was not blocked. Compare the matching records, keep both, or merge this lead into the correct existing record.</div></div></div></div>
<div class="list-group list-group-flush">
@foreach($possibleDuplicates as $duplicate)
<div class="list-group-item p-3"><div class="d-flex flex-column flex-lg-row align-items-lg-center justify-content-between gap-3"><div><div class="fw-bold">{{ $duplicate['name'] ?: 'Unnamed lead' }} <span class="badge bg-warning text-dark ms-1">Matched {{ implode(' + ', $duplicate['matched_on']) }}</span></div><div class="small text-muted">{{ $duplicate['email'] ?: 'No email' }} · {{ $duplicate['mobile'] ?: 'No mobile' }} · {{ $duplicate['status'] ?: 'No status' }}</div></div><div class="d-flex gap-2"><a class="btn btn-outline-navy btn-sm" href="{{ route('admin.leads.lead-details',$duplicate['database_id']) }}"><i class="bi bi-eye me-1"></i>View existing</a><form method="POST" action="{{ route('admin.leads.merge',$lead->id) }}" onsubmit="return confirm('Merge this lead into the selected existing record? Contact details and history will be preserved.');">@csrf<input type="hidden" name="target_lead_id" value="{{ $duplicate['database_id'] }}"><button class="btn btn-warning btn-sm"><i class="bi bi-intersect me-1"></i>Merge</button></form></div></div></div>
@endforeach
</div>
</div>
@endif
@if($possibleCustomer)
<div class="alert alert-warning mb-4">
<h5 class="mb-1">Is this an existing customer?</h5>
<p class="mb-3"><a class="fw-semibold" href="{{ route('admin.customers.customer-details',$possibleCustomer->id) }}">{{ trim($possibleCustomer->first_name.' '.$possibleCustomer->last_name) }}</a> has {{ strcasecmp((string) $possibleCustomer->email,(string) $lead->email)===0 ? 'the same email but a different mobile number' : 'a different mobile number' }}, ending in {{ substr($possibleCustomer->mobile,-4) }}.</p>
<div class="d-flex flex-wrap gap-2">@foreach(['existing'=>['Yes, same customer','btn-navy'],'new'=>['No, create a new customer','btn-outline-navy']] as $choice=>[$label,$style])<form method="POST" action="{{ route('admin.leads.customer',$lead->id) }}">@csrf<input type="hidden" name="choice" value="{{ $choice }}"><button class="btn btn-sm {{ $style }}">{{ $label }}</button></form>@endforeach</div>
</div>
@endif
<div class="row g-4"><div class="col-xl-4"><div class="card card-custom p-4 mb-4">
<div class="d-flex align-items-center gap-3"><div class="rounded-circle bg-navy text-white d-flex align-items-center justify-content-center fs-4 fw-bold" style="width:58px;height:58px">{{ strtoupper(substr($name,0,1)) }}</div><div><h4 class="mb-0 text-navy">{{ $name }}</h4><div class="text-muted">{{ $lead->company_name ?: 'Individual lead' }}</div>@if(!empty($lead->linkedin_profile_url) && str_starts_with($lead->linkedin_profile_url, 'https://'))<a class="small" href="{{ $lead->linkedin_profile_url }}" target="_blank" rel="noopener noreferrer nofollow"><i class="bi bi-linkedin"></i> LinkedIn profile</a>@endif</div></div>
<div class="d-flex gap-2 mt-3"><span class="badge bg-light text-dark">{{ $lead->status_name ?: 'New' }}</span><span class="badge {{ $lead->ai_temperature==='hot'?'bg-danger':'bg-primary' }}">{{ ucfirst($lead->ai_temperature ?: 'unscored') }} · {{ round($lead->ai_score ?: $lead->final_score) }}</span></div>
<div class="d-flex flex-wrap gap-2 mt-3" aria-label="Contact this lead">
@foreach([['call','Call','bi-telephone-fill','btn-navy'],['whatsapp','WhatsApp','bi-whatsapp','btn-success'],['email','Email','bi-envelope-fill','btn-outline-navy']] as [$channel,$label,$icon,$style])
@if(isset($contactLinks[$channel]))<a href="{{ $contactLinks[$channel] }}" data-contact-log="{{ route('admin.leads.contact',[$lead->id,$channel]) }}" class="btn btn-sm {{ $style }} flex-fill" @if($channel==='whatsapp') target="_blank" rel="noopener" @endif><i class="bi {{ $icon }} me-1"></i>{{ $label }}</a>
@else<span class="btn btn-sm btn-light disabled flex-fill" title="{{ $channel==='email' ? 'No email address saved' : 'No mobile number saved' }}"><i class="bi {{ $icon }} me-1"></i>{{ $label }}</span>@endif
@endforeach
</div><hr>
@foreach([['Email',$lead->email],['Mobile',trim(($lead->mobile_country_code ?: '').' '.($lead->mobile ?: ''))],['Branch',$lead->branch_name ?: 'All branches'],['Source',$lead->source_name],['Assigned to',$lead->assigned_to_name ?: 'Unassigned'],['Priority',\App\Services\Crm\LeadCatalog::priority($lead->priority)],['Budget',\App\Services\Crm\LeadCatalog::budget($lead->budget_min_minor,$lead->budget_max_minor,$lead->currency)],['Location',$lead->location_text],['Expected purchase',$lead->expected_purchase_at ? \Carbon\Carbon::parse($lead->expected_purchase_at)->format('d M Y') : null],['Next follow-up',!$terminal && $lead->next_followup_at ? \Carbon\Carbon::parse($lead->next_followup_at)->timezone('Asia/Kolkata')->format('d M Y, h:i A').' IST' : null]] as $row)<div class="d-flex justify-content-between gap-3 py-1"><span class="small text-muted">{{ $row[0] }}</span><span class="small fw-semibold text-end">{{ $row[1] ?: '—' }}</span></div>@endforeach
@if($customer)<div class="d-flex justify-content-between gap-3 py-1"><span class="small text-muted">Customer</span><a class="small fw-semibold text-end" href="{{ route('admin.customers.customer-details',$customer->id) }}">{{ trim($customer->first_name.' '.$customer->last_name) }}</a></div>@endif
<div class="mt-3 p-3 bg-light rounded"><div class="small text-muted">Requirement</div><div>{{ $lead->requirement ?: 'No requirement recorded.' }}</div></div>@if($tags->isNotEmpty())<div class="mt-3"><div class="small text-muted mb-1">Tags</div><div class="d-flex flex-wrap gap-1">@foreach($tags as $tag)<span class="badge" style="background:{{ $tag->color ?: '#2563eb' }}">{{ $tag->name }}</span>@endforeach</div></div>@endif
@if($customFields->isNotEmpty())<div class="mt-3 border-top pt-2"><div class="small text-muted fw-semibold mb-1">Custom fields</div>@foreach($customFields as $field)@php($fieldValue=$field->value_text ?? $field->value_number ?? $field->value_date ?? $field->value_json)<div class="d-flex justify-content-between gap-3 py-1"><span class="small text-muted">{{ $field->name }}</span><span class="small fw-semibold text-end">{{ is_string($fieldValue) ? $fieldValue : json_encode($fieldValue) }}</span></div>@endforeach</div>@endif
@if($terminal)<div class="alert alert-secondary mt-3 mb-0"><i class="bi bi-lock me-1"></i>This lead is closed. Status and close actions are locked.</div>@endif
</div>
@if(!$terminal)<div class="card card-custom p-4 mb-4"><h6 class="fw-bold">Lead stage</h6><form method="POST" action="{{ route('admin.leads.progress',$lead->id) }}">@csrf<label class="visually-hidden" for="lead-stage">Stage</label><select id="lead-stage" name="status" class="form-select mb-2" required>@foreach($openStatuses as $status)<option value="{{ $status->code }}" @selected((int)$status->id===(int)$lead->status_id)>{{ $status->name }}</option>@endforeach</select><input name="note" maxlength="2000" class="form-control mb-2" placeholder="Note (optional)"><button class="btn btn-outline-navy w-100">Update stage</button></form></div>
<div class="card card-custom p-4 mb-4"><h6 class="fw-bold">Assign lead</h6><form method="POST" action="{{ route('admin.leads.assign',$lead->id) }}">@csrf<select name="employee_id" class="form-select mb-2" required><option value="">Select eligible employee</option>@foreach($employees as $employee)<option value="{{ $employee->id }}">{{ $employee->name }} · {{ $employee->role_name }}</option>@endforeach</select><input name="reason" class="form-control mb-2" placeholder="Assignment reason (optional)"><button class="btn btn-navy w-100">Assign</button></form></div>
<div class="card card-custom p-4"><h6 class="fw-bold">Close lead</h6><form method="POST" action="{{ route('admin.leads.status',$lead->id) }}">@csrf<select name="status" class="form-select mb-2" required><option value="won">Won</option><option value="not_interested">Not Interested</option><option value="rejected">Rejected</option>@if($statuses->contains('code','lost'))<option value="lost">Lost</option>@endif</select><input type="number" min="0" step="0.01" name="deal_value" class="form-control mb-2" placeholder="Deal value for Won"><textarea name="reason" class="form-control mb-2" placeholder="Outcome/reason"></textarea><button class="btn btn-success w-100">Update final status</button></form></div>@endif
</div>
<div class="col-xl-8">
@if($conversation || $analysis)<div class="card card-custom p-4 mb-4"><h5 class="text-navy"><i class="bi bi-whatsapp text-success me-2"></i>Conversation-derived intelligence</h5>@if($conversation)<div class="small text-muted mb-2">WhatsApp conversation {{ $conversation->public_id }} · {{ $conversation->sentiment ?: 'No sentiment' }}</div><p>{{ $conversation->summary ?: 'Conversation is linked; no summary is available yet.' }}</p>@endif @if($analysis)<div class="row g-2">@foreach($analysis as $key=>$value)@if(is_scalar($value) && $value!=='')<div class="col-md-6"><div class="bg-light rounded p-2"><small class="text-muted">{{ str($key)->headline() }}</small><div>{{ $value }}</div></div></div>@endif @endforeach</div>@endif</div>@endif
@include('admin.leads._call-summary')
<ul class="nav nav-tabs" role="tablist"><li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#activity">Activity</button></li><li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#remarks">Remarks ({{ $remarks->count() }})</button></li><li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#followups">Follow-ups ({{ $followups->count() }})</button></li></ul>
<div class="tab-content card card-custom border-top-0 rounded-top-0 p-4"><div class="tab-pane fade show active" id="activity">
<form method="POST" action="{{ route('admin.leads.activities.store',$lead->id) }}" class="row g-2 mb-4">@csrf<div class="col-md-3"><select name="activity_type" class="form-select"><option value="call">Call</option><option value="email">Email</option><option value="meeting">Meeting</option><option value="whatsapp">WhatsApp</option><option value="note">Note</option></select></div><div class="col-md-4"><input name="subject" class="form-control" placeholder="Activity subject" required></div><div class="col-md-3"><input name="description" class="form-control" placeholder="Details"></div><div class="col-md-2"><button class="btn btn-navy w-100">Add</button></div></form>
@forelse($activities as $activity)<div class="border-start border-3 border-primary ps-3 pb-3 mb-3"><div class="fw-semibold">{{ $activity->subject ?: str($activity->activity_type)->headline() }}</div><div class="small" style="white-space:pre-line;overflow-wrap:anywhere">{{ $activity->description }}</div><div class="text-muted small">{{ $activity->actor_name ?: 'System' }} · {{ \Carbon\Carbon::parse($activity->activity_at ?: $activity->created_at)->timezone('Asia/Kolkata')->format('d M Y, h:i A') }} IST</div></div>@empty<p class="text-muted">No activity recorded.</p>@endforelse</div>
<div class="tab-pane fade" id="remarks"><form method="POST" action="{{ route('admin.leads.remarks.store',$lead->id) }}" class="mb-4">@csrf<textarea name="remark" class="form-control @error('remark') is-invalid @enderror" rows="3" placeholder="Add an internal remark" required>{{ old('remark') }}</textarea>@error('remark')<div class="invalid-feedback">{{ $message }}</div>@enderror<div class="d-flex justify-content-between mt-2"><label><input type="checkbox" name="is_pinned" value="1"> Pin remark</label><button class="btn btn-navy btn-sm">Save remark</button></div></form>@forelse($remarks as $remark)<div class="border rounded p-3 mb-2"><div>{{ $remark->remark }}</div><div class="small text-muted">{{ $remark->author_name }} · {{ \Carbon\Carbon::parse($remark->created_at)->timezone('Asia/Kolkata')->format('d M Y, h:i A') }} IST {{ $remark->is_pinned ? '· Pinned' : '' }}</div></div>@empty<p class="text-muted">No remarks.</p>@endforelse</div>
<div class="tab-pane fade" id="followups">
<p class="text-muted">Schedule internal reminders, record results and preserve reschedule history.</p>
<a class="btn btn-primary mb-3" href="{{ route('admin.leads.follow-up-calendar',['lead'=>$lead->public_id,'tab'=>'all']) }}">{{ $terminal ? 'Follow-up history' : 'Schedule Follow-up / History' }}</a>
@forelse($followups as $followup)
<div class="border rounded-3 p-3 mb-2">
<strong>{{ ucfirst($followup->followup_type) }} · {{ in_array($followup->status,['pending','scheduled']) && \Carbon\Carbon::parse($followup->scheduled_at)->isPast() ? 'Overdue' : ucfirst($followup->status) }}</strong>
<div class="small text-muted">{{ \Carbon\Carbon::parse($followup->scheduled_at)->timezone('Asia/Kolkata')->format('d M Y, h:i A') }} IST · {{ $followup->assigned_name }}</div>
<div>{{ $followup->notes }}</div>@if($followup->result_note)<div>Result: {{ $followup->result_note }}</div>@endif
</div>
@empty<p class="text-muted">No follow-ups yet.</p>@endforelse
</div></div>
</div></div>
<script>
document.querySelectorAll('[data-contact-log]').forEach(function (link) {
    link.addEventListener('click', function () {
        var body = new FormData();
        body.append('_token', document.querySelector('meta[name="csrf-token"]').content);
        navigator.sendBeacon(link.dataset.contactLog, body);
    });
});
</script>
@endsection
