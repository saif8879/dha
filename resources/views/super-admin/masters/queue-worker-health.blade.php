@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Queue Worker Cluster Telemetry (Laravel Horizon / Redis)</h4>
        <p class="text-muted small mb-0">Active queue workers, jobs per minute, and failed job queue status</p>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <x-kpi-card title="Active Queue Workers" value="12 Workers" trend="Supervisor Active" icon="bi-cpu" color="success" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="Jobs Processed / Min" value="1,420 Jobs" trend="High Velocity" icon="bi-speedometer" color="primary" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="Failed Jobs Queue" value="0 Failed" trend="100% Clean" icon="bi-shield-check" color="info" />
    </div>
</div>
@endsection
