@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">System Incident & Status Page Log</h4>
        <p class="text-muted small mb-0">Public status page incident reporting (Meta Graph API degraded performance, Redis queue backlog)</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Incident Title</th>
                        <th>Affected Component</th>
                        <th>Impact Level</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-semibold text-navy">Meta WhatsApp Webhook High Latency</td>
                        <td>WhatsApp API Webhooks</td>
                        <td><span class="badge bg-warning text-dark">MINOR DEGRADATION</span></td>
                        <td><span class="badge bg-success">RESOLVED</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
