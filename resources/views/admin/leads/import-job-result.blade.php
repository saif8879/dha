@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Import Job Summary (Step 3 of 3)" 
    subtitle="View background import processing results, total leads inserted, and error log"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Leads' => '/admin/leads/lead-list', 'Import Result' => '#']"
>
</x-page-header>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <x-kpi-card title="Total Leads Imported" value="242 Leads" trend="Successful" icon="bi-check-circle" color="success" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="Duplicates Skipped" value="3 Records" trend="Dedup Enabled" icon="bi-files" color="warning" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="Failed Rows" value="0 Errors" trend="100% Clean" icon="bi-x-circle" color="info" />
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4 text-center">
        <div class="my-4">
            <i class="bi bi-patch-check-fill text-success display-2"></i>
            <h4 class="fw-bold text-navy mt-3">Import Job Completed Successfully!</h4>
            <p class="text-muted">242 leads were added to your pipeline and auto-assigned based on active rules.</p>
        </div>
        
        <div class="d-flex justify-content-center gap-3">
            <a href="/admin/leads/lead-list" class="btn btn-navy"><i class="bi bi-person-lines-fill me-1"></i> View Leads Directory</a>
            <a href="/admin/leads/pipeline-kanban" class="btn btn-outline-navy"><i class="bi bi-kanban me-1"></i> Open Pipeline Kanban</a>
        </div>
    </div>
</div>
@endsection
