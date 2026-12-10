@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">SLA Breach Escalation Monitor</h4>
        <p class="text-muted small mb-0">Tickets approaching or exceeding Service Level Agreement (SLA) first-response time targets</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Ticket ID</th>
                        <th>Tenant</th>
                        <th>Target SLA Response</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><span class="badge bg-light text-dark font-monospace">TCK-2026-039</span></td>
                        <td>Demo Corp</td>
                        <td>4 Hours SLA</td>
                        <td><span class="badge bg-danger">SLA BREACHED (Overdue 45m)</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
