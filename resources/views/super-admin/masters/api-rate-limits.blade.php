@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Global API Rate Limiting Master</h4>
        <p class="text-muted small mb-0">Throttling limits for public REST API endpoints and tenant API keys (60 req/min vs 600 req/min)</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4">
        <h6 class="fw-bold text-navy mb-3">Rate Limit Rules</h6>
        <div class="mb-3">
            <label class="form-label fw-semibold">Public API Requests Per Minute (Per IP)</label>
            <input type="number" class="form-control" value="60" style="max-width: 300px;">
        </div>
        <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Save Throttling Rules</button>
    </div>
</div>
@endsection
