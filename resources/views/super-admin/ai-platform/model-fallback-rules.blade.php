@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Model Failover & Fallback Rules</h4>
        <p class="text-muted small mb-0">Automatic failover routing (e.g., fallback to Gemini 1.5 Flash if OpenAI API rate limit 429 occurs)</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4">
        <h6 class="fw-bold text-navy mb-3">Failover Chain Rules</h6>
        <div class="p-3 bg-light rounded-3 border mb-3">
            <div class="fw-semibold text-navy">Primary Model: OpenAI GPT-4o</div>
            <div class="text-muted small">↓ If 429 Rate Limit or 5xx Error occurs</div>
            <div class="fw-semibold text-success">Fallback Model: Google Gemini 1.5 Pro</div>
        </div>
        <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Save Fallback Chain</button>
    </div>
</div>
@endsection
