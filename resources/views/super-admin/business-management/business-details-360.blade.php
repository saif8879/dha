@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Business 360° Profile</h4>
        <p class="text-muted small mb-0">Full tenant telemetry, user roster, branch breakdown, and WhatsApp WABA health</p>
    </div>
    <a href="/super-admin/business-management/business-directory" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Directory</a>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm rounded-3 p-3">
            <small class="text-muted d-block">Tenant Name</small>
            <span class="fw-bold text-navy fs-5">Dhanode Tech Ltd</span>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm rounded-3 p-3">
            <small class="text-muted d-block">Active Plan</small>
            <span class="badge bg-primary fs-6 w-auto align-self-start mt-1">Growth Plan</span>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm rounded-3 p-3">
            <small class="text-muted d-block">Total Leads Ingested</small>
            <span class="fw-bold text-success fs-5">1,420 Leads</span>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm rounded-3 p-3">
            <small class="text-muted d-block">WhatsApp API Status</small>
            <span class="badge bg-success fs-6 w-auto align-self-start mt-1">WABA Connected</span>
        </div>
    </div>
</div>
@endsection
