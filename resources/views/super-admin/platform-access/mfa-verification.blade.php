@extends('layouts.super-admin')

@section('content')
<div class="row justify-content-center py-5">
    <div class="col-md-5">
        <div class="card border-0 shadow-lg rounded-4 text-center">
            <div class="card-body p-5">
                <i class="bi bi-phone-vibrate text-success display-3 mb-3 d-block"></i>
                <h4 class="fw-bold text-navy">MFA Security Verification</h4>
                <p class="text-muted small mb-4">Enter the 6-digit TOTP code from your Google Authenticator app</p>

                <form action="/super-admin/platform-dashboard/platform-overview-dashboard" method="GET">
                    <div class="mb-4">
                        <input type="text" class="form-control form-control-lg text-center font-monospace fs-3 letter-spacing-2" placeholder="000 000" maxlength="6" required>
                    </div>
                    <button type="submit" class="btn btn-success w-100 py-2 fw-semibold"><i class="bi bi-shield-check me-1"></i> Verify & Open Admin Portal</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
