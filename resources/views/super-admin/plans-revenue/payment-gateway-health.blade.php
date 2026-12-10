@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Payment Gateway Health & Webhook Listeners</h4>
        <p class="text-muted small mb-0">Uptime and webhook delivery telemetry for Razorpay and Stripe gateways</p>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm rounded-3 p-4">
            <h5 class="fw-bold text-navy mb-2"><i class="bi bi-credit-card text-primary me-2"></i>Razorpay Gateway</h5>
            <span class="badge bg-success mb-3">OPERATIONAL (100% Uptime)</span>
            <small class="text-muted d-block">Webhook Endpoint: <code>/api/webhooks/razorpay</code></small>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card border-0 shadow-sm rounded-3 p-4">
            <h5 class="fw-bold text-navy mb-2"><i class="bi bi-stripe text-info me-2"></i>Stripe Billing</h5>
            <span class="badge bg-success mb-3">OPERATIONAL (100% Uptime)</span>
            <small class="text-muted d-block">Webhook Endpoint: <code>/api/webhooks/stripe</code></small>
        </div>
    </div>
</div>
@endsection
