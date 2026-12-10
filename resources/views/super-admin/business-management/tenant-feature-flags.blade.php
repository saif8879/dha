@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Tenant Feature Flag Overrides</h4>
        <p class="text-muted small mb-0">Enable or disable specific beta modules (AI Video Gen, RAG Search, Meta Ad Sync) per business tenant</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4">
        <h6 class="fw-bold text-navy mb-3">Feature Toggles for Tenant ID #1</h6>
        <div class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" id="flagAiVideo" checked>
            <label class="form-check-label fw-semibold" for="flagAiVideo">AI Video Generation Studio (Beta)</label>
        </div>
        <div class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" id="flagMetaAds" checked>
            <label class="form-check-label fw-semibold" for="flagMetaAds">Meta Lead Instant Forms Ingestion</label>
        </div>
        <div class="d-flex justify-content-end pt-3 border-top">
            <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Save Feature Flags</button>
        </div>
    </div>
</div>
@endsection
