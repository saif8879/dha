@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Employee Availability & Status" 
    subtitle="Monitor real-time agent presence, shift readiness, and live workload allocation"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Team & Access' => '/admin/team-access/employee-list', 'Availability' => '#']"
/>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <x-kpi-card title="Online Agents" value="4" icon="bi-person-check-fill" color="emerald" trend="Active Now" />
    </div>
    <div class="col-md-3">
        <x-kpi-card title="In Shift" value="6" icon="bi-clock-history" color="navy" />
    </div>
    <div class="col-md-3">
        <x-kpi-card title="On Break" value="1" icon="bi-cup-hot" color="warning" />
    </div>
    <div class="col-md-3">
        <x-kpi-card title="Offline" value="2" icon="bi-moon" color="secondary" />
    </div>
</div>

<div class="card card-custom border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3 border-bottom">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-person-lines-fill me-2 text-emerald"></i>Agent Availability Roster</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Agent Name</th>
                        <th>Current Status</th>
                        <th>Active Chats</th>
                        <th>Assigned Leads</th>
                        <th class="text-end pe-4">Last Status Update</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="ps-4 fw-semibold text-navy">Nitesh Kumar</td>
                        <td><span class="badge bg-success-subtle text-success"><i class="bi bi-circle-fill me-1" style="font-size: 0.5rem;"></i> Available</span></td>
                        <td>3 Chats</td>
                        <td>12 Leads</td>
                        <td class="text-end pe-4 text-muted small">Just now</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
