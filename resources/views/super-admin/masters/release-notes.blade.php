@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Platform Changelog & Release Notes Master</h4>
        <p class="text-muted small mb-0">Publish platform release notes and version updates displayed to business tenant admins</p>
    </div>
    <button class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i> Publish Release Notes</button>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center mb-2">
            <h5 class="fw-bold text-navy mb-0">Dhanode AI v2.4.0 Release</h5>
            <span class="badge bg-success">PUBLISHED ON 27 AUG 2026</span>
        </div>
        <p class="text-muted small mb-3">Major update introducing Meta Instant Ads Lead Sync, AI Content Studio, and WhatsApp Automated Greetings.</p>
        <ul class="small text-secondary mb-0">
            <li>Added Meta Ads Instant Form mapper and real-time webhook ingestion.</li>
            <li>Added AI Image (Flux 1.1 Pro) and Video Generation Studio.</li>
            <li>Added Credit Wallet top-up billing and GST tax invoices.</li>
        </ul>
    </div>
</div>
@endsection
