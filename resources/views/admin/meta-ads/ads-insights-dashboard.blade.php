@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Meta Ads Performance & ROAS Analytics" 
    subtitle="Analytics dashboard tracking Return on Ad Spend (ROAS), Total Spend, Impressions, CTR, and CPL"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Meta Ads' => '/admin/meta-ads/ads', 'Insights' => '#']"
>
</x-page-header>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <x-kpi-card title="Total Spend" value="₹42,500" trend="+14% this month" icon="bi-wallet2" color="primary" />
    </div>
    <div class="col-md-3">
        <x-kpi-card title="Total Leads" value="284 Leads" trend="From Meta Forms" icon="bi-people" color="success" />
    </div>
    <div class="col-md-3">
        <x-kpi-card title="Cost Per Lead (CPL)" value="₹149.60" trend="-8% Lower" icon="bi-graph-down-arrow" color="info" />
    </div>
    <div class="col-md-3">
        <x-kpi-card title="ROAS Ratio" value="4.2x" trend="High ROI" icon="bi-award" color="warning" />
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-bar-chart me-2"></i>Ad Campaign Performance Summary</h6>
    </div>
    <div class="card-body p-4 text-center">
        <div class="p-5 bg-light rounded-3 border">
            <i class="bi bi-graph-up-arrow text-primary display-3 mb-2 d-block"></i>
            <h5 class="fw-bold text-navy">Meta Marketing Analytics Engine Active</h5>
            <p class="text-muted mb-0">Ad Insights API syncs performance metrics every 6 hours.</p>
        </div>
    </div>
</div>
@endsection
