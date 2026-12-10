@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Global Meta Ad Campaign Sync Monitor</h4>
        <p class="text-muted small mb-0">Platform-wide sync telemetry between Meta Ad Insights API and tenant dashboards</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4 text-center">
        <div class="p-5 bg-light rounded-3 border">
            <i class="bi bi-arrow-repeat text-primary display-3 mb-2 d-block"></i>
            <h5 class="fw-bold text-navy">Campaign Insights Worker Operational</h5>
            <p class="text-muted mb-0">Synced 142 ad campaigns across 28 active Meta Ad accounts.</p>
        </div>
    </div>
</div>
@endsection
