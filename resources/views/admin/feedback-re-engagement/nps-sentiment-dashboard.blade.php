@extends('layouts.admin')

@section('content')
<x-page-header 
    title="NPS & Customer Sentiment Dashboard" 
    subtitle="Net Promoter Score (NPS) distribution, Promoters vs Detractors ratio, and CSAT trends"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Feedback' => '/admin/feedback-re-engagement/feedback-forms', 'NPS Analytics' => '#']"
>
</x-page-header>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <x-kpi-card title="Net Promoter Score" value="+68 NPS" trend="Excellent" icon="bi-award" color="success" />
    </div>
    <div class="col-md-3">
        <x-kpi-card title="Promoters (Score 9-10)" value="78% Audience" trend="64 Customers" icon="bi-emoji-smile" color="success" />
    </div>
    <div class="col-md-3">
        <x-kpi-card title="Passives (Score 7-8)" value="16% Audience" trend="13 Customers" icon="bi-emoji-neutral" color="warning" />
    </div>
    <div class="col-md-3">
        <x-kpi-card title="Detractors (Score 0-6)" value="6% Audience" trend="5 Customers" icon="bi-emoji-frown" color="danger" />
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-pie-chart me-2"></i>CSAT & Sentiment Overview</h6>
    </div>
    <div class="card-body p-4 text-center">
        <div class="p-5 bg-light rounded-3 border">
            <i class="bi bi-bar-chart-line text-success display-3 mb-2 d-block"></i>
            <h5 class="fw-bold text-navy">Customer Health & NPS Index Ready</h5>
            <p class="text-muted mb-0">Calculated across 82 verified post-service customer survey responses.</p>
        </div>
    </div>
</div>
@endsection
