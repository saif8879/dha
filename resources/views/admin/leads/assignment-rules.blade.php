@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Lead Assignment Rules" 
    subtitle="Configure automatic routing engine rules to assign leads based on source, branch, or round-robin capacity"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Leads' => '/admin/leads/lead-list', 'Assignment Rules' => '#']"
>
    <x-slot:actions>
        <button class="btn btn-navy btn-sm" data-bs-toggle="modal" data-bs-target="#newRuleModal"><i class="bi bi-plus-lg me-1"></i> Add New Auto Rule</button>
    </x-slot:actions>
</x-page-header>

<div class="row g-4 mb-4">
    <div class="col-md-6 col-lg-3">
        <x-kpi-card title="Active Routing Rules" value="4 Rules" trend="Enabled" icon="bi-diagram-3" color="primary" />
    </div>
    <div class="col-md-6 col-lg-3">
        <x-kpi-card title="Auto-Routed Today" value="48 Leads" trend="100% Routed" icon="bi-lightning-charge" color="success" />
    </div>
    <div class="col-md-6 col-lg-3">
        <x-kpi-card title="Routing Strategy" value="Round Robin" trend="Equal Load" icon="bi-arrow-repeat" color="info" />
    </div>
    <div class="col-md-6 col-lg-3">
        <x-kpi-card title="Fall-back Handling" value="Unassigned Queue" trend="Safe Mode" icon="bi-shield-check" color="secondary" />
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-sliders me-2"></i>Configured Lead Distribution Rules</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Rule Name</th>
                        <th>Condition / Trigger</th>
                        <th>Target Team / Rep</th>
                        <th>Strategy</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <div class="fw-semibold text-navy">Website High-Value Leads</div>
                            <small class="text-muted">Est Value > ₹50,000</small>
                        </td>
                        <td><span class="badge bg-light text-dark">Source = Website & Value > 50k</span></td>
                        <td>Senior Sales Executives</td>
                        <td><span class="badge bg-info text-dark">Round Robin</span></td>
                        <td><span class="badge bg-success-subtle text-success border border-success-subtle">Active</span></td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-light border"><i class="bi bi-pencil"></i></button>
                            <button class="btn btn-sm btn-light border text-danger"><i class="bi bi-trash"></i></button>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <div class="fw-semibold text-navy">WhatsApp Inbound Inquiries</div>
                            <small class="text-muted">Inbound chat message</small>
                        </td>
                        <td><span class="badge bg-light text-dark">Channel = WhatsApp</span></td>
                        <td>Customer Support Team</td>
                        <td><span class="badge bg-primary text-white">Capacity Based</span></td>
                        <td><span class="badge bg-success-subtle text-success border border-success-subtle">Active</span></td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-light border"><i class="bi bi-pencil"></i></button>
                            <button class="btn btn-sm btn-light border text-danger"><i class="bi bi-trash"></i></button>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <div class="fw-semibold text-navy">Meta Lead Form Ads</div>
                            <small class="text-muted">Instant Form campaigns</small>
                        </td>
                        <td><span class="badge bg-light text-dark">Source = Facebook/Instagram</span></td>
                        <td>Inside Sales Reps</td>
                        <td><span class="badge bg-info text-dark">Round Robin</span></td>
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
