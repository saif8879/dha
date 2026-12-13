@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Employee Profile: {{ $employee->name ?? 'User' }}" 
    subtitle="View contact info, assigned branches, active RBAC roles, and activity overview"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Team & Access' => '/admin/team-access/employee-list', 'Details' => '#']"
>
    <x-slot:actions>
        <a href="/admin/team-access/employee-list" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Back</a>
        <a href="/admin/team-access/edit-employee/{{ $employee->id }}" class="btn btn-navy btn-sm"><i class="bi bi-pencil me-1"></i> Edit Profile</a>
    </x-slot:actions>
</x-page-header>

<div class="row g-4">
    <div class="col-md-4">
        <div class="card card-custom border-0 shadow-sm rounded-3 p-4 text-center">
            <div class="bg-navy text-white rounded-circle d-inline-flex align-items-center justify-content-center mx-auto mb-3" style="width: 72px; height: 72px; font-size: 1.8rem; font-weight: bold;">
                {{ strtoupper(substr($employee->name ?? 'U', 0, 1)) }}
            </div>
            <h5 class="fw-bold text-navy mb-1">{{ $employee->name ?? 'Employee' }}</h5>
            <p class="text-muted small mb-2">{{ $employee->email }}</p>
            <div class="mb-3">
                <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 text-capitalize">
                    {{ $employee->status ?? 'Active' }}
                </span>
            </div>
            <hr>
            <div class="text-start small">
                <div class="d-flex justify-content-between py-1">
                    <span class="text-muted">Mobile:</span>
                    <span class="fw-medium text-navy">{{ $employee->mobile ?? 'N/A' }}</span>
                </div>
                <div class="d-flex justify-content-between py-1">
                    <span class="text-muted">Designation:</span>
                    <span class="fw-medium text-navy">{{ $profile->designation ?? 'Not provided' }}</span>
                </div>
                <div class="d-flex justify-content-between py-1">
                    <span class="text-muted">Joined:</span>
                    <span class="fw-medium text-navy">{{ $employee->created_at ? \Illuminate\Support\Carbon::parse($employee->created_at)->format('d M Y') : 'Not recorded' }}</span>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-8">
        <div class="card card-custom border-0 shadow-sm rounded-3 p-4">
            <h6 class="fw-bold text-navy mb-3"><i class="bi bi-person-lines-fill me-2 text-emerald"></i>Professional Information</h6>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label small text-muted">Full Name</label>
                    <div class="fw-semibold text-navy">{{ $employee->name }}</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label small text-muted">Email Address</label>
                    <div class="fw-semibold text-navy">{{ $employee->email }}</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label small text-muted">Mobile Number</label>
                    <div class="fw-semibold text-navy">{{ $employee->mobile ?? 'Not provided' }}</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label small text-muted">Timezone</label>
                    <div class="fw-semibold text-navy">{{ $employee->timezone ?? 'Asia/Kolkata' }}</div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
