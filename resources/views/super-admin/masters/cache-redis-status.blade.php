@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Redis In-Memory Cache Cluster Telemetry</h4>
        <p class="text-muted small mb-0">Memory utilization, key eviction rate, and hit ratio for Redis cache cluster</p>
    </div>
    <button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash me-1"></i> Flush Application Cache</button>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4 text-center">
        <div class="p-5 bg-light rounded-3 border">
            <i class="bi bi-cpu-fill text-primary display-3 mb-2 d-block"></i>
            <h5 class="fw-bold text-navy">Redis Memory: 142 MB / 2 GB (7% Used)</h5>
            <p class="text-muted mb-0">Cache hit ratio: <strong>96.4%</strong> • Key count: 48,250 active keys.</p>
        </div>
    </div>
</div>
@endsection
