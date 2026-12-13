@extends('layouts.super-admin')

@section('content')
<x-page-header 
    title="Platform Global Overview" 
    subtitle="Totals saved in Dhanode for all businesses"
    :breadcrumbs="['Super Admin' => '#', 'Overview' => '#']"
/>

<div class="row g-4 mb-4">
    <div class="col-md-6 col-lg-4">
        <x-kpi-card title="Registered Businesses" :value="$totalBusinesses" icon="bi-buildings" color="navy" />
    </div>
    <div class="col-md-6 col-lg-4">
        <x-kpi-card title="Platform Users" :value="$totalUsers" icon="bi-people" color="emerald" />
    </div>
    <div class="col-md-6 col-lg-4">
        <x-kpi-card title="Subscriptions" :value="$totalSubscriptions" icon="bi-cash-coin" color="teal" />
    </div>
</div>

<div class="card card-custom p-4">
    <h5 class="fw-bold text-navy mb-2">System Health</h5>
    <p class="text-muted">Check the database, cache, queue, scheduled jobs and connected services.</p>
    <div><a href="{{ route('platform-admin.health') }}" class="btn btn-primary btn-sm">Open system health</a></div>
</div>
@endsection
