@extends('layouts.admin')

@section('content')
<x-page-header
    title="{{ $employee->name ?? 'Staff member' }}"
    subtitle="Contact details, role, branches and recent work"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Staff' => '/admin/team-access/employee-list', 'Details' => '#']"
>
    <x-slot:actions>
        <a href="/admin/team-access/employee-list" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Back</a>
        <a href="/admin/team-access/edit-employee/{{ $employee->id }}" class="btn btn-navy btn-sm"><i class="bi bi-pencil me-1"></i> Edit</a>
    </x-slot:actions>
</x-page-header>

@php($status = $employee->employment_status ?? 'active')
<div class="row g-4">
    <div class="col-md-4">
        <div class="card card-custom border-0 shadow-sm rounded-3 p-4 text-center">
            <div class="bg-navy text-white rounded-circle d-inline-flex align-items-center justify-content-center mx-auto mb-3" style="width: 72px; height: 72px; font-size: 1.8rem; font-weight: bold;">
                {{ strtoupper(mb_substr($employee->name ?? 'U', 0, 1)) }}
            </div>
            <h2 class="h5 fw-bold text-navy mb-1">{{ $employee->name ?? 'Staff member' }}</h2>
            <p class="text-muted small mb-2">{{ $employee->email }}</p>
            <div class="mb-3">
                <span class="badge {{ $status === 'active' ? 'bg-success-subtle text-success border-success-subtle' : 'bg-secondary-subtle text-secondary border-secondary-subtle' }} border px-3 py-1 text-capitalize">{{ $status }}</span>
            </div>
            <hr>
            <div class="text-start small">
                <div class="d-flex justify-content-between py-1"><span class="text-muted">Mobile:</span><span class="fw-medium text-navy">{{ $employee->mobile ? trim(($employee->mobile_country_code ?? '').' '.$employee->mobile) : 'Not added' }}</span></div>
                <div class="d-flex justify-content-between py-1"><span class="text-muted">Job title:</span><span class="fw-medium text-navy">{{ $profile->designation ?? 'Not added' }}</span></div>
                <div class="d-flex justify-content-between py-1"><span class="text-muted">Joined:</span><span class="fw-medium text-navy">{{ $employee->created_at ? \Illuminate\Support\Carbon::parse($employee->created_at)->format('d M Y') : 'Not recorded' }}</span></div>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card card-custom border-0 shadow-sm rounded-3 p-4 mb-4">
            <h3 class="h6 fw-bold text-navy mb-3"><i class="bi bi-shield-check me-2 text-emerald"></i>Role and branches</h3>
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="small text-muted mb-1">Role</div>
                    <div class="fw-semibold text-navy">{{ $isOwner ? 'Owner (full access)' : ($employee->role ?: 'No role yet') }}</div>
                </div>
                <div class="col-md-6">
                    <div class="small text-muted mb-1">Branches</div>
                    @if($isOwner)
                        <div class="fw-semibold text-navy">All branches</div>
                    @elseif($branches->isEmpty())
                        <div class="fw-semibold text-navy">Whole business (no branch picked)</div>
                    @else
                        <div class="d-flex flex-wrap gap-1">@foreach($branches as $branch)<span class="badge bg-light text-dark border">{{ $branch->name }}@if($branch->code) ({{ $branch->code }})@endif @if($branch->is_primary)<span class="text-muted">· main</span>@endif</span>@endforeach</div>
                    @endif
                </div>
            </div>
        </div>
        <div class="card card-custom border-0 shadow-sm rounded-3 p-4">
            <h3 class="h6 fw-bold text-navy mb-3"><i class="bi bi-clock-history me-2 text-emerald"></i>Recent work</h3>
            @forelse($activity as $item)
                <div class="d-flex justify-content-between gap-3 py-2 {{ $loop->last ? '' : 'border-bottom' }} small">
                    <div><span class="fw-medium text-navy">{{ $item->what }}</span> <span class="badge bg-light text-muted border ms-1">{{ $item->area }}</span></div>
                    <span class="text-muted text-nowrap">{{ \App\Support\IndiaTime::show($item->at) }}</span>
                </div>
            @empty
                <p class="text-muted small mb-0">No work recorded yet. Lead updates and other changes they make will show here.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
