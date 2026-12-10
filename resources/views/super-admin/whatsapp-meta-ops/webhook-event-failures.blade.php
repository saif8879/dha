@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">WhatsApp Webhook Ingestion Failure Audit</h4>
        <p class="text-muted small mb-0">Audit log of failed inbound Meta WhatsApp webhooks (signature mismatch, expired tokens)</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0 font-monospace small">
                <thead class="table-light">
                    <tr>
                        <th>Timestamp</th>
                        <th>WABA ID</th>
                        <th>Error Type</th>
                        <th>Error Payload</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>09:12 AM</td>
                        <td>waba_987123</td>
                        <td><span class="badge bg-warning text-dark">TOKEN_EXPIRED</span></td>
                        <td>User access token invalid for WABA 987123</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
