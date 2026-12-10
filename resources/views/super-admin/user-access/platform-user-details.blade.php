@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Super Admin Account Details</h4>
        <p class="text-muted small mb-0">Role privileges, active sessions, and hardware security key devices for superadmin@dhanode.ai</p>
    </div>
    <a href="/super-admin/user-access/platform-users" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Back to Roster</a>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4">
        <div class="d-flex align-items-center gap-3 mb-4">
            <div class="avatar bg-primary text-white rounded-circle d-flex align-items-center justify-content-center fw-bold fs-4" style="width: 56px; height: 56px;">SA</div>
            <div>
                <h5 class="fw-bold text-navy mb-0">Super Admin Operator</h5>
                <span class="text-muted small">superadmin@dhanode.ai • Super Admin Role</span>
            </div>
        </div>

        <div class="d-flex gap-2 pt-3 border-top">
            <a href="/super-admin/user-access/password-reset-override" class="btn btn-outline-primary btn-sm"><i class="bi bi-key me-1"></i> Force Password Reset</a>
            <a href="/super-admin/user-access/user-session-terminate" class="btn btn-outline-danger btn-sm"><i class="bi bi-x-circle me-1"></i> Terminate Sessions</a>
        </div>
    </div>
</div>
@endsection
