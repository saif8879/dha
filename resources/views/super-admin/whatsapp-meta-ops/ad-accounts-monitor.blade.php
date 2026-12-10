@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Global Meta Ad Accounts Monitor</h4>
        <p class="text-muted small mb-0">Platform-wide audit of connected Meta Ad Accounts and Instant Lead Form integrations</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0 font-monospace small">
                <thead class="table-light">
                    <tr>
                        <th>Ad Account ID</th>
                        <th>Tenant Business</th>
                        <th>Currency</th>
                        <th>Account Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><code>act_1029384756</code></td>
                        <td>Dhanode AI Corp</td>
                        <td>INR (₹)</td>
                        <td><span class="badge bg-success">ACTIVE</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
