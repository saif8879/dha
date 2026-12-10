@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Support Agent CSAT & Response Metrics</h4>
        <p class="text-muted small mb-0">Average resolution time, first-contact resolution (FCR), and tenant CSAT ratings by agent</p>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <x-kpi-card title="Avg Resolution Time" value="48 Mins" trend="Fast Support" icon="bi-clock-history" color="success" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="First Contact Resolution" value="84.2%" trend="High Efficiency" icon="bi-check-circle" color="primary" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="Support CSAT Rating" value="4.9 / 5.0" trend="Tenant Rating" icon="bi-star" color="warning" />
    </div>
</div>
@endsection
