@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Edit Employee: {{ $employee->name ?? 'User' }}" 
    subtitle="Update contact details, job title, and internal notes"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Team & Access' => '/admin/team-access/employee-list', 'Edit' => '#']"
>
    <x-slot:actions>
        <a href="/admin/team-access/employee-list" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Cancel</a>
    </x-slot:actions>
</x-page-header>

<div class="card card-custom border-0 shadow-sm rounded-3 p-4 max-w-3xl">
    <form action="{{ route('admin.team-access.update-employee', $employee->id) }}" method="POST">
        @method('PUT')
        @csrf
        @if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold small text-secondary">Full Name</label>
                <input type="text" name="name" maxlength="30" pattern="[\p{L}\p{M} .'\-]+" class="form-control" value="{{ old('name', $employee->name ?? '') }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold small text-secondary">Email Address</label>
                <input type="email" name="email" class="form-control" value="{{ old('email', $employee->email ?? '') }}" required>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold small text-secondary">Mobile Number</label>
                <input id="employee-mobile" type="text" name="mobile" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" class="form-control" value="{{ old('mobile', $employee->mobile ?? '') }}">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold small text-secondary">Designation</label>
                <input type="text" name="designation" maxlength="20" class="form-control" value="{{ old('designation', $profile->designation ?? '') }}" placeholder="Sales Representative">
            </div>
            <div class="col-md-6"><label class="form-label fw-semibold small text-secondary">Employee Role</label><select name="role_id" class="form-select" required>@foreach($roles as $role)<option value="{{ $role->id }}" @selected((int)old('role_id', $employee->role_id)===(int)$role->id)>{{ $role->name }}</option>@endforeach</select></div>
            <div class="col-md-6"><label class="form-label fw-semibold small text-secondary">Employment Status</label><select name="employment_status" class="form-select" required>@foreach(['active'=>'Active','inactive'=>'Inactive','suspended'=>'Suspended'] as $value=>$label)<option value="{{ $value }}" @selected(old('employment_status', $employee->employment_status)===$value)>{{ $label }}</option>@endforeach</select></div>
        </div>

        <div class="mt-4 pt-3 border-top">
            <button type="submit" class="btn btn-navy"><i class="bi bi-check-lg me-1"></i> Save Changes</button>
            <a href="/admin/team-access/employee-list" class="btn btn-outline-secondary ms-2">Cancel</a>
        </div>
    </form>
</div>
<script>document.getElementById('employee-mobile').addEventListener('input', function () { this.value = this.value.replace(/\D/g, '').slice(0, 10); });</script>
@endsection
