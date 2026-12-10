@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Provision New Tenant Account (Super Admin Override)</h4>
        <p class="text-muted small mb-0">Manually provision a business tenant with custom plan limits and initial admin credentials</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4">
        <form action="#" method="POST">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Business Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" placeholder="e.g. Apex Auto Solutions" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Owner Admin Email <span class="text-danger">*</span></label>
                    <input type="email" name="email" class="form-control" placeholder="owner@apexauto.com" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Assign Membership Plan</label>
                    <select name="plan" class="form-select">
                        <option value="growth" selected>Growth Plan (₹14,999/mo)</option>
                        <option value="enterprise">Enterprise Tier (Custom)</option>
                    </select>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                <a href="/super-admin/business-management/business-directory" class="btn btn-light">Cancel</a>
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Provision Tenant</button>
            </div>
        </form>
    </div>
</div>
@endsection
