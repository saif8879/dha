@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Super Admin Role-Based Access Control (RBAC)</h4>
        <p class="text-muted small mb-0">Manage platform super admin security roles and granular permission sets</p>
    </div>
    <a href="/super-admin/user-access/create-platform-role" class="btn btn-primary btn-sm"><i class="bi bi-shield-plus me-1"></i> Build Platform Role</a>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Platform Role Title</th>
                        <th>Assigned Scope</th>
                        <th>User Count</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-semibold text-navy">Full Platform Super Admin</td>
                        <td>Global Read/Write + Tenant Impersonation</td>
                        <td><span class="badge bg-primary">3 Operators</span></td>
                        <td><span class="badge bg-success">ACTIVE</span></td>
                        <td class="text-end"><button class="btn btn-sm btn-light border"><i class="bi bi-pencil"></i></button></td>
                    </tr>
                    <tr>
                        <td class="fw-semibold text-navy">Support Tier 2 Specialist</td>
                        <td>Support Ticket Resolution & Tenant Read-Only</td>
                        <td><span class="badge bg-secondary">5 Operators</span></td>
                        <td><span class="badge bg-success">ACTIVE</span></td>
                        <td class="text-end"><button class="btn btn-sm btn-light border"><i class="bi bi-pencil"></i></button></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
