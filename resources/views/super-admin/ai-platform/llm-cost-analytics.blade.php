@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">LLM Token Cost & Margin Analytics</h4>
        <p class="text-muted small mb-0">Track raw API costs vs credit revenue generated across all tenants</p>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <x-kpi-card title="Total API Costs" value="₹42,150" trend="This Month" icon="bi-wallet2" color="danger" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="Credit Revenue" value="₹1,84,500" trend="This Month" icon="bi-cash-stack" color="success" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="Gross Margin %" value="77.1%" trend="High Margin" icon="bi-pie-chart" color="primary" />
    </div>
</div>
@endsection
