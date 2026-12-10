@extends('layouts.super-admin')

@section('content')
<x-page-header 
    title="Platform Global Overview" 
    subtitle="Super Admin central control panel for multi-tenant SaaS health, revenue, and infrastructure"
    :breadcrumbs="['Super Admin' => '#', 'Overview' => '#']"
/>

<div class="row g-4 mb-4">
    <div class="col-md-6 col-lg-4">
        <x-kpi-card title="Registered Businesses" :value="$totalBusinesses" icon="bi-buildings" color="navy" trend="+18%" trendType="up" />
    </div>
    <div class="col-md-6 col-lg-4">
        <x-kpi-card title="Platform Users" :value="$totalUsers" icon="bi-people" color="emerald" trend="+32%" trendType="up" />
    </div>
    <div class="col-md-6 col-lg-4">
        <x-kpi-card title="Active Subscriptions" :value="$totalSubscriptions" icon="bi-cash-coin" color="teal" trend="+12%" trendType="up" />
    </div>
</div>

<div class="card card-custom p-4">
    <h5 class="fw-bold text-navy mb-3"><i class="bi bi-shield-check text-danger me-2"></i> System Health & Audit Status</h5>
    <div class="d-flex align-items-center gap-3">
        <span class="badge bg-success p-2.5"><i class="bi bi-check-lg me-1"></i> Database Connections Normal</span>
        <span class="badge bg-success p-2.5"><i class="bi bi-check-lg me-1"></i> Redis & Queue Workers Active</span>
        <span class="badge bg-info p-2.5 text-dark"><i class="bi bi-cpu me-1"></i> LLM Gateways Operational</span>
    </div>
</div>
@endsection
