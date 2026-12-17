@extends('layouts.admin')
@section('content')
<x-page-header title="Activity Log" subtitle="Who did what in this business, and when. Newest first." :breadcrumbs="['Dashboard'=>'/admin/dashboard/owner-dashboard','Activity Log'=>'#']"/>
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<form method="get" action="{{ route('admin.integrations-system.activity-log') }}" class="card border-0 shadow-sm mb-3"><div class="card-body row g-2 align-items-end">
    <div class="col-sm-6 col-lg-3"><label class="form-label small fw-semibold" for="activity-person">Person</label>
        <select id="activity-person" name="person" class="form-select form-select-sm"><option value="">Everyone</option>@foreach($people as $id => $name)<option value="{{ $id }}" @selected((string) ($filters['person'] ?? '') === (string) $id)>{{ $name }}</option>@endforeach</select></div>
    <div class="col-sm-6 col-lg-3"><label class="form-label small fw-semibold" for="activity-kind">Type</label>
        <select id="activity-kind" name="kind" class="form-select form-select-sm"><option value="">All types</option>@foreach($kinds as $value => $label)<option value="{{ $value }}" @selected(($filters['kind'] ?? '') === $value)>{{ $label }}</option>@endforeach</select></div>
    <div class="col-sm-6 col-lg-2"><label class="form-label small fw-semibold" for="activity-from">From</label><input id="activity-from" type="date" name="from" class="form-control form-control-sm" value="{{ $filters['from'] ?? '' }}"></div>
    <div class="col-sm-6 col-lg-2"><label class="form-label small fw-semibold" for="activity-to">To</label><input id="activity-to" type="date" name="to" class="form-control form-control-sm" value="{{ $filters['to'] ?? '' }}"></div>
    <div class="col-lg-2 d-flex gap-2"><button class="btn btn-navy btn-sm flex-grow-1">Show</button>@if(array_filter($filters))<a class="btn btn-light btn-sm" href="{{ route('admin.integrations-system.activity-log') }}">Clear</a>@endif</div>
</div></form>
<div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead class="table-light"><tr><th>When</th><th>Who</th><th>What</th><th>Details</th><th>Type</th></tr></thead>
    <tbody>
    @forelse($rows as $row)
        <tr><td class="text-nowrap">{{ $row->when }}</td><td>{{ $row->who }}</td><td>{{ $row->what }}</td>
            <td>@if($row->url)<a href="{{ $row->url }}">{{ $row->detail }}</a>@else{{ $row->detail ?: '—' }}@endif</td><td><span class="badge bg-light text-dark">{{ $row->kind }}</span></td></tr>
    @empty
        <tr><td colspan="5" class="text-center text-muted py-4">{{ array_filter($filters) ? 'Nothing matches these filters.' : 'No activity yet.' }}</td></tr>
    @endforelse
    </tbody>
</table></div>@if($rows->hasPages())<div class="card-footer">{{ $rows->links() }}</div>@endif</div>
<p class="small text-muted mt-2">Lead history, customer changes, credit orders, data downloads, account deletion requests and LinkedIn actions are recorded here.</p>
@endsection
