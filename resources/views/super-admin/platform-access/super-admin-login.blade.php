@extends('layouts.super-admin')

@section('content')
<div class="row justify-content-center py-5">
    <div class="col-md-5">
        <div class="card border-0 shadow-lg rounded-4">
            <div class="card-body p-5 text-center">
                <div class="mb-4">
                    <i class="bi bi-shield-lock-fill text-primary display-3"></i>
                    <h3 class="fw-bold text-navy mt-3">Platform Super Admin</h3>
                    <p class="text-muted small">Restricted System Operations & Governance Portal</p>
                </div>

                <form action="/super-admin/platform-access/mfa-verification" method="GET">
                    <div class="mb-3 text-start">
                        <label class="form-label fw-semibold">Super Admin Email</label>
                        <input type="email" class="form-control" value="superadmin@dhanode.ai" required>
                    </div>

                    <div class="mb-4 text-start">
                        <label class="form-label fw-semibold">Master Security Password</label>
                        <input type="password" class="form-control" value="••••••••••••" required>
                    </div>

                    <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold"><i class="bi bi-arrow-right-circle me-1"></i> Continue to MFA Challenge</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
