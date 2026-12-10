@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Bulk Lead Import (Step 1 of 3)" 
    subtitle="Upload CSV or Excel file containing lead contacts to import into your pipeline"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Leads' => '/admin/leads/lead-list', 'Import' => '#']"
>
</x-page-header>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body p-4 text-center">
                <div class="mb-4">
                    <i class="bi bi-file-earmark-excel text-success display-3"></i>
                    <h5 class="fw-bold text-navy mt-3">Upload Lead Spreadsheet</h5>
                    <p class="text-muted">Supported formats: .csv, .xlsx, .xls (Max size: 10MB)</p>
                </div>
                
                <form action="/admin/leads/import-mapping-validation" method="GET">
                    <div class="border border-2 border-dashed rounded-3 p-5 mb-4 bg-light">
                        <i class="bi bi-cloud-arrow-up display-5 text-muted mb-2 d-block"></i>
                        <span class="fw-semibold text-navy">Drag & drop your CSV file here</span>
                        <div class="text-muted small my-2">or</div>
                        <label class="btn btn-outline-navy btn-sm"><i class="bi bi-folder2-open me-1"></i> Browse Files<input type="file" class="d-none"></label>
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                        <a href="#" class="text-navy text-decoration-none small"><i class="bi bi-download me-1"></i> Download Sample CSV Template</a>
                        <button type="submit" class="btn btn-navy"><i class="bi bi-arrow-right me-1"></i> Continue to Column Mapping</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
