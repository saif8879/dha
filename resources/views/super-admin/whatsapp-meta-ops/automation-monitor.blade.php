@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Global Workflow & Automation Monitor</h4>
        <p class="text-muted small mb-0">Platform telemetry for automated greeting rules, lead assignment triggers, and CSAT dispatches</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0 font-monospace small">
                <thead class="table-light">
                    <tr>
                        <th>Automation Engine</th>
                        <th>Events Triggered Today</th>
                        <th>Success Rate</th>
                        <th>Queue Health</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-semibold text-navy">WhatsApp Auto-Responder Engine</td>
                        <td>12,450 Executions</td>
                        <td><span class="badge bg-success">99.8%</span></td>
                        <td><span class="badge bg-success">HEALTHY</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
