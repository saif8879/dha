@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">WhatsApp WABA Infrastructure Monitor</h4>
        <p class="text-muted small mb-0">Platform-wide monitor of all connected WhatsApp Business Accounts (WABA), tier limits, and quality ratings</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>WABA ID</th>
                        <th>Tenant Business</th>
                        <th>Phone Number</th>
                        <th>Messaging Tier</th>
                        <th>Quality Rating</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><code>waba_98712345</code></td>
                        <td class="fw-semibold text-navy">Dhanode AI Corp</td>
                        <td>+91 9876543210</td>
                        <td><span class="badge bg-primary">TIER 10K / DAY</span></td>
                        <td><span class="badge bg-success">GREEN (HIGH)</span></td>
                        <td><span class="badge bg-success">CONNECTED</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
