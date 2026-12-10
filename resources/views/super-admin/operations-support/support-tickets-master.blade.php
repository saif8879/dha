@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Global Support Tickets Master Portal</h4>
        <p class="text-muted small mb-0">Platform-wide triage directory for support tickets submitted across all business tenants</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Ticket ID</th>
                        <th>Tenant Business</th>
                        <th>Subject</th>
                        <th>Assigned Agent</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><span class="badge bg-light text-dark font-monospace">TCK-2026-042</span></td>
                        <td>Dhanode AI Corp</td>
                        <td class="fw-semibold text-navy">WhatsApp Meta Template Approval Help</td>
                        <td>Vikram Support Tech</td>
                        <td><span class="badge bg-danger">HIGH</span></td>
                        <td><span class="badge bg-success">OPEN</span></td>
                        <td class="text-end">
                            <a href="/super-admin/operations-support/ticket-queue-assignment" class="btn btn-sm btn-light border"><i class="bi bi-person-gear"></i> Assign</a>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
