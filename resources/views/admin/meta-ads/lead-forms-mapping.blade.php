@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Meta Instant Lead Form Mappings" 
    subtitle="Map Facebook / Instagram Lead Form questions to Dhanode Lead fields for automatic real-time ingestion"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Meta Ads' => '/admin/meta-ads/ads', 'Lead Forms' => '#']"
>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-diagram-2 me-2"></i>Form Field Mappings</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Meta Form Name</th>
                        <th>Meta Form Field</th>
                        <th>Dhanode CRM Field</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-semibold text-navy">Lead_Form_Automation_2026</td>
                        <td><code>full_name</code></td>
                        <td><span class="badge bg-light text-dark">Lead Name</span></td>
                        <td><span class="badge bg-success">Mapped</span></td>
                        <td class="text-end"><button class="btn btn-sm btn-light border"><i class="bi bi-pencil"></i></button></td>
                    </tr>
                    <tr>
                        <td class="fw-semibold text-navy">Lead_Form_Automation_2026</td>
                        <td><code>phone_number</code></td>
                        <td><span class="badge bg-light text-dark">Mobile Number</span></td>
                        <td><span class="badge bg-success">Mapped</span></td>
                        <td class="text-end"><button class="btn btn-sm btn-light border"><i class="bi bi-pencil"></i></button></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
