@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">WhatsApp BSP Provider Health</h4>
        <p class="text-muted small mb-0">Latency, API token expiration, and status of Meta Cloud API service nodes</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4 text-center">
        <div class="p-5 bg-light rounded-3 border">
            <i class="bi bi-cloud-check text-success display-3 mb-2 d-block"></i>
            <h5 class="fw-bold text-navy">Meta Graph API v20.0 Status</h5>
            <p class="text-muted mb-0">Latency: <strong>92ms</strong> • Operational across all 14 tenant WABA nodes.</p>
        </div>
    </div>
</div>
@endsection
