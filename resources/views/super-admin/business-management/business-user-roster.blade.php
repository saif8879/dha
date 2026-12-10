@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Global Business User Roster</h4>
        <p class="text-muted small mb-0">Platform-wide directory of all business owner, manager, and agent accounts</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>User Name</th>
                        <th>Email Address</th>
                        <th>Tenant Company</th>
                        <th>Assigned Role</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-semibold text-navy">Amit Sharma</td>
                        <td>amit@dhanode.ai</td>
                        <td>Dhanode AI Corp</td>
                        <td><span class="badge bg-primary">Business Owner</span></td>
                        <td><span class="badge bg-success">ACTIVE</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
