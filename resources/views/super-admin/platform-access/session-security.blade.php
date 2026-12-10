@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Super Admin Session Security</h4>
        <p class="text-muted small mb-0">Active admin sessions, token revocation, and idle timeouts</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-shield-lock me-2"></i>Active Super Admin Sessions</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0 font-monospace small">
                <thead class="table-light">
                    <tr>
                        <th>Admin Email</th>
                        <th>IP Address</th>
                        <th>User Agent</th>
                        <th>Last Active</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>superadmin@dhanode.ai</td>
                        <td><code>192.168.1.104</code></td>
                        <td>Chrome 128 (Linux x86_64)</td>
                        <td><span class="badge bg-success">Current Session</span></td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-outline-danger"><i class="bi bi-x-circle me-1"></i> Revoke</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
