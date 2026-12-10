@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Global Platform Super Admin Activity Trail</h4>
        <p class="text-muted small mb-0">Immutable audit log of all administrative actions performed across the entire system</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0 font-monospace small">
                <thead class="table-light">
                    <tr>
                        <th>Timestamp</th>
                        <th>Super Admin</th>
                        <th>Action Performed</th>
                        <th>Target Object</th>
                        <th>IP Address</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>10:48 AM</td>
                        <td>superadmin@dhanode.ai</td>
                        <td><span class="badge bg-primary">ROLE_CREATE</span></td>
                        <td>Created platform role 'AI Operations Specialist'</td>
                        <td><code>192.168.1.104</code></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
