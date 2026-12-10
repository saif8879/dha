@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">System SMS Gateways Master (Twilio / MSG91)</h4>
        <p class="text-muted small mb-0">Configure fallback SMS OTP gateways for Super Admin MFA and verification codes</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Gateway Name</th>
                        <th>API Provider</th>
                        <th>DLT Sender ID</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-semibold text-navy">MSG91 India OTP Gateway</td>
                        <td>MSG91 DLT</td>
                        <td><code>DHANOD</code></td>
                        <td><span class="badge bg-success">ACTIVE</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
