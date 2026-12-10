@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Global Security Policies Master</h4>
        <p class="text-muted small mb-0">Password complexity rules, session timeout limits, and MFA enforcement policies</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4">
        <h6 class="fw-bold text-navy mb-3">Password & Session Rules</h6>
        <div class="form-check form-switch mb-3">
            <input class="form-check-input" type="checkbox" id="mfaEnforce" checked>
            <label class="form-check-label fw-semibold" for="mfaEnforce">Enforce Mandatory 2FA for All Super Admin Accounts</label>
        </div>
        <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Save Security Policies</button>
    </div>
</div>
@endsection
