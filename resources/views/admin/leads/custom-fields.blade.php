@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Custom Lead Fields" 
    subtitle="Define custom fields (e.g. Budget Range, Preferred Location, Industry) for capture forms"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Leads' => '/admin/leads/lead-list', 'Custom Fields' => '#']"
>
    <x-slot:actions>
        <button class="btn btn-navy btn-sm" data-bs-toggle="modal" data-bs-target="#addFieldModal"><i class="bi bi-plus-lg me-1"></i> Add Custom Field</button>
    </x-slot:actions>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-ui-checks me-2"></i>Active Custom Field Schema</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Field Label</th>
                        <th>Field Key</th>
                        <th>Field Type</th>
                        <th>Required</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-semibold text-navy">Annual Budget Range</td>
                        <td><code>annual_budget</code></td>
                        <td><span class="badge bg-light text-dark">Dropdown</span></td>
                        <td><span class="badge bg-danger-subtle text-danger border border-danger-subtle">Yes</span></td>
                        <td><span class="badge bg-success-subtle text-success border border-success-subtle">Active</span></td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-light border"><i class="bi bi-pencil"></i></button>
                            <button class="btn btn-sm btn-light border text-danger"><i class="bi bi-trash"></i></button>
                        </td>
                    </tr>
                    <tr>
                        <td class="fw-semibold text-navy">Target Implementation Date</td>
                        <td><code>target_date</code></td>
                        <td><span class="badge bg-light text-dark">Date Picker</span></td>
                        <td><span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle">No</span></td>
                        <td><span class="badge bg-success-subtle text-success border border-success-subtle">Active</span></td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-light border"><i class="bi bi-pencil"></i></button>
                            <button class="btn btn-sm btn-light border text-danger"><i class="bi bi-trash"></i></button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
