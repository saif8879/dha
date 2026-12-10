@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Create Super Admin Platform Role</h4>
        <p class="text-muted small mb-0">Define permission privileges across tenant management, AI platform config, and system masters</p>
    </div>
    <a href="/super-admin/user-access/platform-roles-permissions" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Back to Roles</a>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4">
        <form action="#" method="POST">
            @csrf
            <div class="mb-3">
                <label class="form-label fw-semibold">Role Name <span class="text-danger">*</span></label>
                <input type="text" name="name" class="form-control" placeholder="e.g. AI Operations Specialist" required>
            </div>
            <div class="mb-4">
                <label class="form-label fw-semibold">Select Granted Privileges</label>
                <div class="row g-2">
                    <div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" checked><label class="form-check-label">Manage AI Providers</label></div></div>
                    <div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox" checked><label class="form-check-label">View LLM Analytics</label></div></div>
                    <div class="col-md-4"><div class="form-check"><input class="form-check-input" type="checkbox"><label class="form-check-label">Tenant Impersonation</label></div></div>
                </div>
            </div>
            <div class="d-flex justify-content-end pt-3 border-top">
                <button type="submit" class="btn btn-primary"><i class="bi bi-shield-check me-1"></i> Create Platform Role</button>
            </div>
        </form>
    </div>
</div>
@endsection
