@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Super Admin Platform Users</h4>
        <p class="text-muted small mb-0">Internal platform operators, DevOps engineers, support agents, and security admins</p>
    </div>
    <button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#newSuperAdminUserModal"><i class="bi bi-person-plus me-1"></i> Add Super Admin</button>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Admin Name</th>
                        <th>Email Address</th>
                        <th>Platform Role</th>
                        <th>MFA Status</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-semibold text-navy">Super Admin Operator</td>
                        <td>superadmin@dhanode.ai</td>
                        <td><span class="badge bg-primary">Full Platform Admin</span></td>
                        <td><span class="badge bg-success">MFA ENABLED</span></td>
                        <td><span class="badge bg-success">ACTIVE</span></td>
                        <td class="text-end">
                            <a href="/super-admin/user-access/platform-user-details/1" class="btn btn-sm btn-light border"><i class="bi bi-eye"></i> Details</a>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
