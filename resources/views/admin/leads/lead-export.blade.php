@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Export Leads Data" 
    subtitle="Export filtered lead lists, custom field values, and pipeline history into CSV or Excel format"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Leads' => '/admin/leads/lead-list', 'Export' => '#']"
>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4">
        <form action="#" method="GET">
            <h6 class="fw-bold text-navy mb-3"><i class="bi bi-funnel me-2"></i>Configure Export Filters</h6>
            
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Pipeline Stage Filter</label>
                    <select name="stage" class="form-select">
                        <option value="">All Pipeline Stages</option>
                        <option value="new">New Leads</option>
                        <option value="contacted">Contacted</option>
                        <option value="qualified">Qualified</option>
                        <option value="converted">Converted / Won</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Lead Source Filter</label>
                    <select name="source" class="form-select">
                        <option value="">All Lead Sources</option>
                        <option value="website">Website</option>
                        <option value="whatsapp">WhatsApp</option>
                        <option value="meta">Meta Ads</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Date Range</label>
                    <input type="text" class="form-control" placeholder="Select date range (e.g. Last 30 days)">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Export File Format</label>
                    <select name="format" class="form-select">
                        <option value="csv">CSV (Comma Separated Values)</option>
                        <option value="xlsx">Excel (.xlsx)</option>
                    </select>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                <a href="/admin/leads/lead-list" class="btn btn-light">Cancel</a>
                <button type="submit" class="btn btn-navy"><i class="bi bi-download me-1"></i> Generate & Download Export</button>
            </div>
        </form>
    </div>
</div>
@endsection
