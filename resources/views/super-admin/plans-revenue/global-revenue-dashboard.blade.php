@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Global Revenue & Financial Overview</h4>
        <p class="text-muted small mb-0">Platform-wide total gross revenue, subscription collections, and credit wallet sales</p>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <x-kpi-card title="Monthly Recurring Revenue (MRR)" value="₹6,29,958" trend="+18% vs last month" icon="bi-graph-up-arrow" color="success" />
    </div>
    <div class="col-md-3">
        <x-kpi-card title="Annual Run Rate (ARR)" value="₹75,59,496" trend="Projected ARR" icon="bi-award" color="primary" />
    </div>
    <div class="col-md-3">
        <x-kpi-card title="Credit Top-up Sales" value="₹1,84,500" trend="This Month" icon="bi-wallet2" color="info" />
    </div>
    <div class="col-md-3">
        <x-kpi-card title="Net Revenue (excl. GST)" value="₹6,89,900" trend="Total Monthly" icon="bi-cash-coin" color="warning" />
    </div>
</div>
@endsection
