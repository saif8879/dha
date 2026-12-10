@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Global Platform Data Retention Rules</h4>
        <p class="text-muted small mb-0">System-wide auto-purge schedules for audit logs, temporary media uploads, and expired webhooks</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4">
        <h6 class="fw-bold text-navy mb-3">Auto-Purge Schedule</h6>
        <div class="mb-3">
            <label class="form-label fw-semibold">Purge System Audit Logs Older Than</label>
            <select class="form-select" style="max-width: 400px;">
                <option value="90">90 Days</option>
                <option value="180" selected>180 Days (6 Months)</option>
                <option value="365">365 Days (1 Year)</option>
            </select>
        </div>
        <button class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Save Retention Policy</button>
    </div>
</div>
@endsection
