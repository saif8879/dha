@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Employee Performance Analytics" 
    subtitle="Evaluate response times, lead conversion rates, and task completion metrics"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Team & Access' => '/admin/team-access/employee-list', 'Performance' => '#']"
/>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <x-kpi-card title="Avg First Response" value="1.4 min" icon="bi-lightning-charge" color="emerald" trend="Faster" />
    </div>
    <div class="col-md-3">
        <x-kpi-card title="Lead Conversion" value="28.4%" icon="bi-graph-up-arrow" color="navy" trend="+3.2%" />
    </div>
    <div class="col-md-3">
        <x-kpi-card title="Resolved Inquiries" value="482" icon="bi-check2-all" color="primary" />
    </div>
    <div class="col-md-3">
        <x-kpi-card title="Follow-up Adherence" value="98.5%" icon="bi-calendar-check" color="teal" />
    </div>
</div>

<div class="card card-custom border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3 border-bottom">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-bar-chart-fill me-2 text-emerald"></i>Daily Performance Log</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Date</th>
                        <th>Leads Contacted</th>
                        <th>Deals Closed</th>
                        <th>WhatsApp Messages Handled</th>
                        <th class="text-end pe-4">Resolution Score</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="ps-4 fw-semibold text-navy">{{ now()->format('d M, Y') }}</td>
                        <td>42 Leads</td>
                        <td><span class="badge bg-success-subtle text-success">8 Closed</span></td>
                        <td>156 Messages</td>
                        <td class="text-end pe-4"><span class="badge bg-primary">96%</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
