@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Privacy & Data Retention Controls" 
    subtitle="Manage GDPR data compliance, customer PII anonymization policies, and auto-delete logs schedule"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Security' => '#', 'Privacy Controls' => '#']"
>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4">
        <form action="#" method="POST">
            @csrf
            <h6 class="fw-bold text-navy mb-3"><i class="bi bi-shield-check me-2"></i>Data Retention & Anonymization Rules</h6>
            
            <div class="mb-4">
                <label class="form-label fw-semibold">Customer PII Auto-Anonymization (GDPR)</label>
                <select name="retention" class="form-select">
                    <option value="never" selected>Keep Customer Data Until Manual Request</option>
                    <option value="365">Anonymize Inactive Customers After 365 Days</option>
                    <option value="730">Anonymize Inactive Customers After 2 Years</option>
                </select>
                <small class="text-muted">Replaces phone numbers and email addresses with hashed strings while preserving aggregate reporting stats.</small>
            </div>

            <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                <button type="submit" class="btn btn-navy"><i class="bi bi-check-lg me-1"></i> Save Privacy Controls</button>
            </div>
        </form>
    </div>
</div>
@endsection
