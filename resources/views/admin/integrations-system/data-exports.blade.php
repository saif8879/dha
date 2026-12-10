@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Data Exports Library" 
    subtitle="Download generated CSV/XLSX export archives for lead lists, customer files, and financial reports"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Integrations' => '#', 'Data Exports' => '#']"
>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-download me-2"></i>Generated Export Packages</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Export Package Name</th>
                        <th>Type</th>
                        <th>File Size</th>
                        <th>Generated At</th>
                        <th class="text-end">Download</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><span class="fw-semibold text-navy">Leads_Export_Aug2026.csv</span></td>
                        <td><span class="badge bg-light text-dark">CSV</span></td>
                        <td>1.8 MB</td>
                        <td>Today, 09:30 AM</td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-navy"><i class="bi bi-download me-1"></i> Download</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
