@extends('layouts.admin')

@section('content')
<x-page-header
    title="Download Leads"
    subtitle="Download your leads as a CSV file, which opens in Excel and Google Sheets"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Leads' => '/admin/leads/lead-list', 'Download' => '#']"
/>

@if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif

<form method="GET" action="{{ route('admin.leads.lead-export.download') }}" class="card card-custom p-4">
    <p class="text-muted">You can download {{ number_format($total) }} {{ Str::plural('lead', $total) }}. Leave a field empty to include everything.</p>
    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label fw-semibold" for="exportStatus">Status</label>
            <select id="exportStatus" name="status" class="form-select"><option value="">All statuses</option>@foreach($statuses as $status)<option value="{{ $status->code }}" @selected(old('status') === $status->code)>{{ $status->name }}</option>@endforeach</select>
        </div>
        <div class="col-md-6">
            <label class="form-label fw-semibold" for="exportSource">Source</label>
            <select id="exportSource" name="source_id" class="form-select"><option value="">All sources</option>@foreach($sources as $source)<option value="{{ $source->id }}" @selected((string) old('source_id') === (string) $source->id)>{{ $source->name }}</option>@endforeach</select>
        </div>
        <div class="col-md-6">
            <label class="form-label fw-semibold" for="exportFrom">Added from</label>
            <input id="exportFrom" type="date" name="from" class="form-control" value="{{ old('from') }}">
        </div>
        <div class="col-md-6">
            <label class="form-label fw-semibold" for="exportTo">Added until</label>
            <input id="exportTo" type="date" name="to" class="form-control" value="{{ old('to') }}">
        </div>
    </div>
    <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
        <a href="{{ route('admin.leads.lead-list') }}" class="btn btn-light">Cancel</a>
        <button type="submit" class="btn btn-navy">Download CSV</button>
    </div>
</form>
@endsection
