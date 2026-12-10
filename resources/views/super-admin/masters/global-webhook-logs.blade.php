@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Global System Webhook Logs</h4>
        <p class="text-muted small mb-0">Platform-wide audit of all inbound and outbound webhook events</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0 font-monospace small">
                <thead class="table-light">
                    <tr>
                        <th>Timestamp</th>
                        <th>Direction</th>
                        <th>Endpoint</th>
                        <th>Event</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>10:52 AM</td>
                        <td><span class="badge bg-info text-dark">INBOUND</span></td>
                        <td>/api/webhooks/whatsapp</td>
                        <td>messages.upsert</td>
                        <td><span class="badge bg-success">200 OK</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
