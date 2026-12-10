@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Customer Feedback & CSAT Forms" 
    subtitle="Configure post-service CSAT surveys, Net Promoter Score (NPS) forms, and product feedback polls"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Feedback' => '#', 'Forms' => '#']"
>
    <x-slot:actions>
        <a href="/admin/feedback-re-engagement/create-feedback-form" class="btn btn-navy btn-sm"><i class="bi bi-plus-lg me-1"></i> Build Feedback Form</a>
    </x-slot:actions>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-card-checklist me-2"></i>Active Feedback Survey Forms</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Form Title</th>
                        <th>Survey Type</th>
                        <th>Responses Received</th>
                        <th>Avg Score</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <div class="fw-semibold text-navy">Post-Service CSAT Survey</div>
                            <small class="text-muted">Sent 2 hours after service completion</small>
                        </td>
                        <td><span class="badge bg-light text-dark">CSAT (1-5 Stars)</span></td>
                        <td><span class="badge bg-primary">84 Responses</span></td>
                        <td><span class="fw-bold text-success"><i class="bi bi-star-fill text-warning me-1"></i> 4.8 / 5.0</span></td>
                        <td><span class="badge bg-success-subtle text-success border border-success-subtle">ACTIVE</span></td>
                        <td class="text-end">
                            <a href="/admin/feedback-re-engagement/nps-sentiment-dashboard" class="btn btn-sm btn-light border"><i class="bi bi-graph-up me-1"></i> NPS Results</a>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
