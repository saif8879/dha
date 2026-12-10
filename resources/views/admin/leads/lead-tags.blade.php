@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Lead Tags Management" 
    subtitle="Organize, color-code, and filter sales leads using custom organizational tags"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Leads' => '/admin/leads/lead-list', 'Tags' => '#']"
>
    <x-slot:actions>
        <button class="btn btn-navy btn-sm" data-bs-toggle="modal" data-bs-target="#newTagModal"><i class="bi bi-plus-lg me-1"></i> Create New Tag</button>
    </x-slot:actions>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-tags me-2"></i>Active Lead Tags</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Tag Badge</th>
                        <th>Tag Name</th>
                        <th>Associated Leads</th>
                        <th>Created Date</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><span class="badge bg-danger">Hot Prospect</span></td>
                        <td class="fw-semibold text-navy">Hot Prospect</td>
                        <td><span class="badge bg-light text-dark">18 Leads</span></td>
                        <td>12 Jan 2026</td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-light border"><i class="bi bi-pencil"></i></button>
                            <button class="btn btn-sm btn-light border text-danger"><i class="bi bi-trash"></i></button>
                        </td>
                    </tr>
                    <tr>
                        <td><span class="badge bg-primary">Enterprise</span></td>
                        <td class="fw-semibold text-navy">Enterprise Account</td>
                        <td><span class="badge bg-light text-dark">7 Leads</span></td>
                        <td>15 Jan 2026</td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-light border"><i class="bi bi-pencil"></i></button>
                            <button class="btn btn-sm btn-light border text-danger"><i class="bi bi-trash"></i></button>
                        </td>
                    </tr>
                    <tr>
                        <td><span class="badge bg-success">VIP Client</span></td>
                        <td class="fw-semibold text-navy">VIP Referral</td>
                        <td><span class="badge bg-light text-dark">12 Leads</span></td>
                        <td>20 Jan 2026</td>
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
