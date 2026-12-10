@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Tenant Platform Feedback & Feature Requests</h4>
        <p class="text-muted small mb-0">Aggregated feedback, CSAT scores, and requested feature votes submitted by business users</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Feature Request Title</th>
                        <th>Tenant Votes</th>
                        <th>Category</th>
                        <th>Roadmap Stage</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-semibold text-navy">Shopify Abandoned Cart WhatsApp Trigger</td>
                        <td><span class="badge bg-primary">48 Votes</span></td>
                        <td>Integrations</td>
                        <td><span class="badge bg-info text-dark">IN DEVELOPMENT</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
