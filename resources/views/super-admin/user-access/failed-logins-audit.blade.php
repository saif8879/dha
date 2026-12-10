@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Failed Authentication & Intrusion Audit</h4>
        <p class="text-muted small mb-0">Log of failed login attempts, invalid MFA codes, and automatic IP brute-force blocks</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0 font-monospace small">
                <thead class="table-light">
                    <tr>
                        <th>Timestamp</th>
                        <th>Target Email</th>
                        <th>IP Address</th>
                        <th>Failure Reason</th>
                        <th>Action Taken</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>08:14 AM</td>
                        <td>admin@fake-domain.com</td>
                        <td><code>45.12.89.12</code></td>
                        <td><span class="badge bg-danger">INVALID_PASSWORD</span></td>
                        <td><span class="badge bg-warning text-dark">IP Blocked 15 mins</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
