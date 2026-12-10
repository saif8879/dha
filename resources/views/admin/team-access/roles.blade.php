@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Roles & Access Control" 
    subtitle="Configure role-based access control (RBAC), system roles, and custom permissions for team members"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Team & Access' => '/admin/team-access/employee-list', 'Roles' => '#']"
>
    <x-slot:actions>
        <a href="/admin/team-access/employee-list" class="btn btn-outline-navy btn-sm"><i class="bi bi-people me-1"></i> Employees</a>
        <a href="/admin/team-access/invite-employee" class="btn btn-navy btn-sm"><i class="bi bi-person-plus me-1"></i> Invite Employee</a> @if(($webIsBusinessOwner??false)||in_array('roles.manage',$webPermissionCodes??[])||in_array('*',$webPermissionCodes??[]))<a href="{{ route('admin.team-access.roles.create') }}" class="btn btn-primary btn-sm">Create Custom Role</a>@endif
    </x-slot:actions>
</x-page-header>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <x-kpi-card title="Configured Roles" :value="$roles->count()" trend="Active" icon="bi-shield-lock" color="navy" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="System Built-in Roles" :value="$roles->where('is_system', 1)->count()" trend="Protected" icon="bi-lock-fill" color="emerald" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="Custom Roles" :value="$roles->where('is_system', 0)->count()" trend="Customizable" icon="bi-sliders" color="primary" />
    </div>
</div>

<div class="card card-custom border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-shield-check me-2 text-emerald"></i>Defined System & Business Roles</h6>
        <span class="badge bg-light text-muted fw-normal">{{ $roles->count() }} Total Roles</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Role Name & Code</th>
                        <th>Scope Type</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($roles as $role)
                        <tr>
                            <td class="ps-4">
                                <div class="d-flex align-items-center">
                                    <div class="bg-light text-navy rounded-circle p-2 me-3 d-flex align-items-center justify-content-center" style="width: 38px; height: 38px;">
                                        <i class="bi bi-shield-shaded text-emerald"></i>
                                    </div>
                                    <div>
                                        <div class="fw-semibold text-navy">{{ $role->name }}</div>
                                        <div class="small text-muted font-monospace">{{ $role->code }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border text-capitalize px-2.5 py-1">
                                    {{ $role->scope_type ?? 'business' }}
                                </span>
                            </td>
                            <td>
                                @if($role->is_system)
                                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">
                                        <i class="bi bi-lock-fill me-1"></i> System Built-in
                                    </span>
                                @else
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle">
                                        <i class="bi bi-pencil-square me-1"></i> Custom
                                    </span>
                                @endif
                            </td>
                            <td>
                                @if($role->is_active ?? true)
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                                        <i class="bi bi-check-circle me-1"></i> Active
                                    </span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                        <i class="bi bi-x-circle me-1"></i> Inactive
                                    </span>
                                @endif
                            </td>
                            <td class="text-end pe-4">
                                <a href="/admin/team-access/role-permissions/{{ $role->id }}" class="btn btn-sm btn-outline-navy">
                                    <i class="bi bi-key me-1"></i> View Permissions
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-4 text-muted">
                                <i class="bi bi-shield-slash fs-1 d-block mb-2 text-secondary"></i>
                                No roles found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
