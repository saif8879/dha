@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Credit Expiry & Validity Rules</h4>
        <p class="text-muted small mb-0">Configure validity duration (365 days vs Rollover) for monthly subscription credits</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4">
        <h6 class="fw-bold text-navy mb-3">Credit Rollover Settings</h6>
        <div class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" id="rolloverCheck" checked>
            <label class="form-check-label fw-semibold" for="rolloverCheck">Allow Unused Monthly Credits to Rollover to Next Billing Cycle</label>
        </div>
        <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Update Expiry Rules</button>
    </div>
</div>
@endsection
