@extends('layouts.admin')

@section('content')
<x-page-header
    title="Lead Remarks"
    :subtitle="'Internal notes about '.trim($lead->first_name.' '.$lead->last_name)"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Leads' => '/admin/leads/lead-list', 'Remarks' => '#']"
>
    <x-slot:actions>
        <a href="{{ route('admin.leads.lead-details', $lead->id) }}" class="btn btn-outline-primary btn-sm">Open lead</a>
    </x-slot:actions>
</x-page-header>

@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif

<form method="POST" action="{{ route('admin.leads.remarks.store', $lead->id) }}" class="card card-custom p-4 mb-4">
    @csrf
    <label class="form-label fw-semibold" for="remarkText">New remark</label>
    <textarea id="remarkText" name="remark" rows="3" maxlength="5000" required class="form-control @error('remark') is-invalid @enderror">{{ old('remark') }}</textarea>
    @error('remark')<div class="invalid-feedback">{{ $message }}</div>@enderror
    <div class="d-flex justify-content-between align-items-center mt-3">
        <label><input type="checkbox" name="is_pinned" value="1" @checked(old('is_pinned'))> Pin remark</label>
        <button class="btn btn-navy btn-sm">Save remark</button>
    </div>
</form>

<div class="card card-custom p-4">
    @forelse($remarks as $remark)
        <div class="border rounded p-3 mb-2">
            <div style="white-space: pre-line">{{ $remark->remark }}</div>
            <div class="small text-muted">{{ $remark->author_name ?: 'Former member' }} · {{ \Carbon\Carbon::parse($remark->created_at)->timezone('Asia/Kolkata')->format('d M Y, h:i A') }} IST{{ $remark->is_pinned ? ' · Pinned' : '' }}</div>
        </div>
    @empty
        <p class="text-muted mb-0">No remarks yet.</p>
    @endforelse
</div>
@endsection
