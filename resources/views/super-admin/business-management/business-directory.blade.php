@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Global Business Directory</h4>
        <p class="text-muted small mb-0">Platform-wide multi-tenant businesses, subscription plans, and status management</p>
    </div>
    <a href="/super-admin/business-management/create-business-override" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i> Provision New Tenant</a>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bg-building me-2"></i>Registered Tenants List</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Public ID</th>
                        <th>Business Name</th>
                        <th>Owner Email</th>
                        <th>Active Plan</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($businesses ?? [] as $b)
                    <tr>
                        <td><span class="badge bg-light text-dark font-monospace">{{ $b->public_id ?? 'BIZ-' . $b->id }}</span></td>
                        <td class="fw-semibold text-navy">{{ $b->name }}</td>
                        <td>{{ $b->owner_email ?? 'admin@tenant.com' }}</td>
                        <td><span class="badge bg-primary">Growth Tier</span></td>
                        <td><span class="badge bg-success">ACTIVE</span></td>
                        <td class="text-end">
                            <div class="dropdown">
                                <button class="btn btn-sm btn-light border" type="button" data-bs-toggle="dropdown"><i class="bi bi-three-dots-vertical"></i></button>
                                <ul class="dropdown-menu dropdown-menu-end">
                                    <li><a class="dropdown-item" href="/super-admin/business-management/business-details-360/{{ $b->id }}"><i class="bi bi-eye me-2"></i> 360 Profile</a></li>
                                    <li><a class="dropdown-item text-warning" href="/super-admin/business-management/impersonate-tenant/{{ $b->id }}"><i class="bi bi-incognito me-2"></i> Impersonate Admin</a></li>
                                    <li><a class="dropdown-item text-danger" href="/super-admin/business-management/business-suspension-ban/{{ $b->id }}"><i class="bi bi-slash-circle me-2"></i> Suspend Tenant</a></li>
                                </ul>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center py-4 text-muted">No business records found.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
