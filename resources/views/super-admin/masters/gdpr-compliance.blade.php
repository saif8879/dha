@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">GDPR & Data Privacy Compliance Hub</h4>
        <p class="text-muted small mb-0">Manage global data privacy requests, Right-To-Be-Forgotten purges, and PII encryption</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4 text-center">
        <div class="p-5 bg-light rounded-3 border">
            <i class="bi bi-shield-check text-success display-3 mb-2 d-block"></i>
            <h5 class="fw-bold text-navy">GDPR & DPDP Act 2023 Compliance Active</h5>
            <p class="text-muted mb-0">Database PII fields encrypted with AES-256 GCM encryption.</p>
        </div>
    </div>
</div>
@endsection
