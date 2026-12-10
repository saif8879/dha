@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Global System Health Telemetry Dashboard</h4>
        <p class="text-muted small mb-0">Unified system status across MySQL, Redis, AWS S3, Meta Graph API, and OpenAI infrastructure</p>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <x-kpi-card title="MySQL Database" value="HEALTHY" trend="12ms Latency" icon="bi-database" color="success" />
    </div>
    <div class="col-md-3">
        <x-kpi-card title="Redis Cache" value="HEALTHY" trend="4ms Latency" icon="bi-cpu" color="success" />
    </div>
    <div class="col-md-3">
        <x-kpi-card title="Meta API Gateway" value="HEALTHY" trend="92ms Latency" icon="bi-cloud" color="success" />
    </div>
    <div class="col-md-3">
        <x-kpi-card title="OpenAI LLM Engine" value="HEALTHY" trend="120ms Latency" icon="bi-robot" color="success" />
    </div>
</div>
@endsection
