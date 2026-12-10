@extends('layouts.admin')

@section('content')
<x-page-header 
    title="AI Lead Intent & Sentiment Intelligence" 
    subtitle="AI-driven sentiment evaluation, intent extraction, and automated lead conversion probability"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'AI Training' => '/admin/ai-training/ai-readiness-dashboard', 'Lead Intelligence' => '#']"
>
</x-page-header>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <x-kpi-card title="High Intent Leads" value="38 Leads" trend="Score > 80%" icon="bi-fire" color="danger" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="Positive Sentiment" value="74% Chats" trend="Favorable" icon="bi-emoji-smile" color="success" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="AI Recommended Follow-ups" value="12 Actions" trend="High Conversion" icon="bi-lightning" color="warning" />
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-graph-up-arrow me-2"></i>Analyzed Leads & Intent Scores</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Lead Name</th>
                        <th>Extracted Intent</th>
                        <th>Sentiment</th>
                        <th>Conversion Probability</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <div class="fw-semibold text-navy">Rahul Sharma</div>
                            <small class="text-muted">+91 9876543210</small>
                        </td>
                        <td><span class="badge bg-light text-dark">Ready to Buy Automation Tier</span></td>
                        <td><span class="badge bg-success-subtle text-success border border-success-subtle">VERY POSITIVE</span></td>
                        <td>
                            <div class="d-flex align-items-center gap-2">
                                <div class="progress flex-grow-1" style="height: 6px;">
                                    <div class="progress-bar bg-success" style="width: 88%;"></div>
                                </div>
                                <span class="fw-bold text-success small">88%</span>
                            </div>
                        </td>
                        <td class="text-end">
                            <a href="/admin/leads/lead-details/1" class="btn btn-sm btn-navy">View Lead</a>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
