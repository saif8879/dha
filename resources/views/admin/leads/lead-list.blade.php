@extends('layouts.admin')
@section('content')
<x-page-header title="Leads" subtitle="Every enquiry in one place. See who is hot, who is unassigned and who needs a follow-up." :breadcrumbs="['Dashboard'=>'/admin/dashboard/owner-dashboard','Leads'=>'#']">
<x-slot:actions><a href="{{ route('admin.leads.pipeline-kanban') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-kanban me-1" aria-hidden="true"></i>Sales Board</a> <a href="{{ route('admin.leads.follow-up-calendar') }}" class="btn btn-outline-primary btn-sm">Follow-ups</a> <a href="{{ route('admin.leads.lead-export') }}" class="btn btn-outline-primary btn-sm">Download</a> <a href="{{ route('admin.leads.create-lead') }}" class="btn btn-navy btn-sm"><i class="bi bi-plus-lg me-1"></i>Add Lead</a></x-slot:actions>
</x-page-header>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<div class="row g-3 mb-4">
@foreach([['Total Leads',$summary['total'],'primary',null],['Hot Leads',$summary['hot'],'danger','Leads in the Hot stage or marked hot by the AI'],['Unassigned',$summary['unassigned'],'warning',null],['Today',$summary['today'],'success',null]] as [$label,$count,$tone,$hint])
<div class="col-6 col-lg-3"><div class="card card-custom p-3" @if($hint) title="{{ $hint }}" @endif><div class="small text-muted">{{ $label }}</div><div class="fs-3 fw-bold text-{{ $tone }}">{{ $count }}</div></div></div>
@endforeach
</div>
@php($hasBranches = $branches->isNotEmpty())
<div class="card card-custom p-3 mb-4"><form method="GET" class="row g-2 align-items-end">
<div class="col-lg-3"><label class="form-label small fw-semibold" for="lead-search">Search</label><input id="lead-search" name="search" value="{{ request('search') }}" class="form-control" placeholder="Name, phone, email, company or requirement"></div>
@if($hasBranches)<div class="col-md-2"><label class="form-label small fw-semibold" for="lead-branch">Branch</label><select id="lead-branch" name="branch_id" class="form-select"><option value="">All branches</option>@foreach($branches as $branch)<option value="{{ $branch->id }}" @selected((string)request('branch_id')===(string)$branch->id)>{{ $branch->name }}</option>@endforeach</select></div>@endif
<div class="col-md-2"><label class="form-label small fw-semibold" for="lead-status">Stage</label><select id="lead-status" name="status" class="form-select"><option value="">All stages</option>@foreach($statuses as $status)<option value="{{ $status->code }}" @selected(request('status')===$status->code)>{{ $status->name }}</option>@endforeach</select></div>
<div class="col-md-2"><label class="form-label small fw-semibold" for="lead-source">Source</label><select id="lead-source" name="source" class="form-select"><option value="">All sources</option>@foreach($sources as $source)<option value="{{ $source->code }}" @selected(request('source')===$source->code)>{{ $source->name }}</option>@endforeach</select></div>
<div class="col-md-{{ $hasBranches ? 2 : 3 }}"><label class="form-label small fw-semibold" for="lead-temperature">AI temperature</label><select id="lead-temperature" name="temperature" class="form-select"><option value="">All</option>@foreach(['hot','warm','cold'] as $temperature)<option value="{{ $temperature }}" @selected(request('temperature')===$temperature)>{{ ucfirst($temperature) }}</option>@endforeach</select></div>
<div class="col-md-{{ $hasBranches ? 1 : 2 }}"><button class="btn btn-navy w-100"><i class="bi bi-search" aria-hidden="true"></i> Search</button></div></form></div>
<div class="row g-3">
@forelse($leads as $lead)
@php($closed=(bool)$lead->is_final || in_array($lead->status_category,['won','lost']) || $lead->converted_at || $lead->lost_at)
@php($budget=\App\Services\Crm\LeadCatalog::budget($lead->budget_min_minor,$lead->budget_max_minor,$lead->currency))
<div class="col-md-6 col-xl-4"><div class="card card-custom h-100 p-3"><div class="d-flex justify-content-between gap-2"><div style="min-width:0;overflow-wrap:anywhere"><a class="fw-bold text-navy text-decoration-none" href="{{ route('admin.leads.lead-details',$lead->id) }}">{{ trim($lead->first_name.' '.$lead->last_name) }}</a><div class="small text-muted">{{ $lead->company_name ?: 'Individual' }} · {{ $lead->mobile ?: $lead->email }}</div></div><span title="AI lead score" class="badge align-self-start {{ strtolower($lead->ai_temperature)==='hot'?'bg-danger':'bg-light text-dark' }}">{{ $lead->ai_score ? round($lead->ai_score) : 0 }}</span></div>
<hr><div class="d-flex justify-content-between gap-2"><span class="badge bg-light text-dark">{{ $lead->status_name ?: 'New' }}</span><span class="small text-end">{{ $budget ?? 'No budget' }}</span></div>
@php($next=app(\App\Services\Crm\FollowupService::class)->next($lead->id))
@if($next)<a class="small mt-2 {{ $next['overdue']?'text-danger':'text-primary' }}" href="{{ route('admin.leads.follow-up-calendar',['lead'=>$lead->public_id,'tab'=>'all']) }}">{{ ucfirst($next['action']) }} · {{ \Carbon\Carbon::parse($next['scheduled_at'])->timezone('Asia/Kolkata')->format('D d M, h:i A') }} IST {{ $next['overdue']?'· Overdue':'' }}</a>@endif
@if($hasBranches)<div class="small text-muted mt-3"><i class="bi bi-building me-1"></i>{{ $lead->branch_name ?: 'All branches' }}</div>@endif<div class="small text-muted {{ $hasBranches ? '' : 'mt-3' }}"><i class="bi bi-person me-1"></i>{{ $lead->assigned_to_name ?: 'Unassigned' }}</div>
<div class="mt-3 d-flex gap-2"><a class="btn btn-sm btn-outline-navy flex-grow-1" href="{{ route('admin.leads.lead-details',$lead->id) }}">View</a>@unless($closed)<a class="btn btn-sm btn-light" href="{{ route('admin.leads.edit-lead',$lead->id) }}" aria-label="Edit {{ trim($lead->first_name.' '.$lead->last_name) }}"><i class="bi bi-pencil"></i></a>@endunless</div></div></div>
@empty
<div class="col-12">
@if($filtered)
<div class="card card-custom p-5 text-center text-muted">No leads match the selected filters. <a href="{{ route('admin.leads.lead-list') }}">Clear filters</a></div>
@else
<x-empty-state title="No leads yet - add your first lead" description="Add an enquiry by hand, or connect WhatsApp, Meta ads or your website so new leads arrive here on their own." icon="bi-person-plus" :action-url="route('admin.leads.create-lead')" action-label="Add lead" />
@endif
</div>
@endforelse
</div><div class="mt-4">{{ $leads->links() }}</div>
@endsection
