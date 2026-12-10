@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Column Mapping & Validation (Step 2 of 3)" 
    subtitle="Map CSV columns to Dhanode Lead fields and validate data format before importing"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Leads' => '/admin/leads/lead-list', 'Import Mapping' => '#']"
>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4">
        <form action="/admin/leads/import-job-result" method="GET">
            <h6 class="fw-bold text-navy mb-3"><i class="bi bi-diagram-2 me-2"></i>Map CSV Columns to System Fields</h6>
            
            <div class="table-responsive mb-4">
                <table class="table align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>CSV File Column Header</th>
                            <th>Sample Row 1 Data</th>
                            <th>Target Lead Attribute</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td><span class="fw-semibold text-navy">Full_Name</span></td>
                            <td><span class="text-muted">Rohan Malhotra</span></td>
                            <td>
                                <select class="form-select form-select-sm">
                                    <option value="name" selected>Lead Name (Required)</option>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <td><span class="fw-semibold text-navy">Phone_Number</span></td>
                            <td><span class="text-muted">+91 9988776655</span></td>
                            <td>
                                <select class="form-select form-select-sm">
                                    <option value="mobile" selected>Mobile Number</option>
                                </select>
                            </td>
                        </tr>
                        <tr>
                            <td><span class="fw-semibold text-navy">Email_Address</span></td>
                            <td><span class="text-muted">rohan@corp.com</span></td>
                            <td>
                                <select class="form-select form-select-sm">
                                    <option value="email" selected>Email Address</option>
                                </select>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                <a href="/admin/leads/lead-import" class="btn btn-light"><i class="bi bi-arrow-left me-1"></i> Back</a>
                <button type="submit" class="btn btn-navy"><i class="bi bi-check-circle me-1"></i> Start Import Job (245 Rows)</button>
            </div>
        </form>
    </div>
</div>
@endsection
