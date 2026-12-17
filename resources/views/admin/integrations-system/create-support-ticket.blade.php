@extends('layouts.admin')
@section('content')
<x-page-header title="Open Support Ticket" subtitle="Tell us what went wrong. You can attach up to five files; only you and our support team can see them." :breadcrumbs="['Dashboard'=>'/admin/dashboard/owner-dashboard','Help & Support'=>route('admin.integrations-system.support-tickets'),'New ticket'=>'#']"/>
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
<div class="card border-0 shadow-sm"><div class="card-body"><form method="post" enctype="multipart/form-data" action="{{ route('admin.integrations-system.support-tickets.store') }}">@csrf<div class="row g-3">
    <div class="col-md-8"><label class="form-label" for="ticket-subject">Subject</label><input id="ticket-subject" class="form-control" name="subject" maxlength="150" required value="{{ old('subject') }}"></div>
    <div class="col-md-4"><label class="form-label" for="ticket-category">Topic</label><select id="ticket-category" class="form-select" name="category" required>@foreach($categories as $value => $label)<option value="{{ $value }}" @selected(old('category') === $value)>{{ $label }}</option>@endforeach</select></div>
    <div class="col-md-4"><label class="form-label" for="ticket-priority">Priority</label><select id="ticket-priority" class="form-select" name="priority" required>@foreach($priorities as $value => $label)<option value="{{ $value }}" @selected(old('priority', 'normal') === $value)>{{ $label }}</option>@endforeach</select></div>
    <div class="col-md-8"><label class="form-label" for="ticket-files">Attachments</label><input id="ticket-files" class="form-control" type="file" name="attachments[]" multiple accept=".jpg,.jpeg,.png,.pdf,.doc,.docx,.txt"><div class="form-text">Photos, PDF, Word or text files, up to 10 MB each.</div></div>
    <div class="col-12"><label class="form-label" for="ticket-description">Description</label><textarea id="ticket-description" class="form-control" rows="6" name="description" required>{{ old('description') }}</textarea></div>
</div><button class="btn btn-navy mt-3">Submit ticket</button></form></div></div>
<p class="small text-muted mt-3 mb-0">Complaints are handled under our <a href="{{ route('website.grievance') }}" target="_blank" rel="noopener">Grievance Redressal Policy</a>.</p>
@endsection
