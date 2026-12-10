@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Lost Lead Reasons & Analysis" 
    subtitle="Track why deals were lost to improve sales pitch, pricing, and product competitive intelligence"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Leads' => '/admin/leads/lead-list', 'Lost Reasons' => '#']"
>
    <x-slot:actions>
        <button class="btn btn-navy btn-sm" data-bs-toggle="modal" data-bs-target="#newReasonModal"><i class="bi bi-plus-lg me-1"></i> Add Lost Reason</button>
    </x-slot:actions>
</x-page-header>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <x-kpi-card title="High Price / Budget" value="42% of Lost" trend="Top Factor" icon="bi-currency-rupee" color="danger" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="Competitor Chosen" value="28% of Lost" trend="Competitor A" icon="bi-graph-down" color="warning" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="No Response / Unreachable" value="18% of Lost" trend="Cold Leads" icon="bi-telephone-x" color="secondary" />
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-file-earmark-x me-2"></i>Configured Lost Deal Reasons</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Reason Category</th>
                        <th>Description</th>
                        <th>Occurrences</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-semibold text-navy">High Price / Out of Budget</td>
                        <td>Prospect indicated pricing exceeded current quarterly budget limit</td>
                        <td><span class="badge bg-danger">45 Deals</span></td>
                        <td><span class="badge bg-success-subtle text-success border border-success-subtle">Active</span></td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-light border"><i class="bi bi-pencil"></i></button>
                            <button class="btn btn-sm btn-light border text-danger"><i class="bi bi-trash"></i></button>
                        </td>
                    </tr>
                    <tr>
                        <td class="fw-semibold text-navy">Went to Competitor</td>
                        <td>Chosen competing software platform</td>
                        <td><span class="badge bg-warning text-dark">30 Deals</span></td>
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
