@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Follow-up Calendar & Schedule" 
    subtitle="View upcoming follow-up calls, meetings, demos, and pending reminders"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Leads' => '/admin/leads/lead-list', 'Calendar' => '#']"
>
    <x-slot:actions>
        <a href="/admin/leads/create-follow-up" class="btn btn-navy btn-sm"><i class="bi bi-calendar-plus me-1"></i> Schedule Follow-up</a>
    </x-slot:actions>
</x-page-header>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <x-kpi-card title="Today's Follow-ups" value="8 Scheduled" trend="3 Pending" icon="bi-telephone-outbound" color="primary" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="Overdue Follow-ups" value="2 Alerts" trend="Action Needed" icon="bi-exclamation-triangle" color="danger" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="This Week Total" value="34 Tasks" trend="On Track" icon="bi-calendar-check" color="success" />
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-list-task me-2"></i>Upcoming Scheduled Follow-ups</h6>
        <div class="btn-group btn-group-sm">
            <button class="btn btn-outline-secondary active">List View</button>
            <button class="btn btn-outline-secondary">Calendar View</button>
        </div>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Lead Name</th>
                        <th>Follow-up Type</th>
                        <th>Scheduled Time</th>
                        <th>Assigned Rep</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <div class="fw-semibold text-navy">Rahul Sharma</div>
                            <small class="text-muted">+91 9876543210</small>
                        </td>
                        <td><span class="badge bg-primary-subtle text-primary border border-primary-subtle"><i class="bi bi-telephone me-1"></i> Phone Call</span></td>
                        <td><span class="fw-semibold text-navy">Today, 3:30 PM</span></td>
                        <td>Amit Sharma</td>
                        <td><span class="badge bg-warning text-dark">Scheduled</span></td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-success"><i class="bi bi-check-lg"></i> Complete</button>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <div class="fw-semibold text-navy">Sanjay Verma</div>
                            <small class="text-muted">sanjay@example.com</small>
                        </td>
                        <td><span class="badge bg-info-subtle text-info border border-info-subtle"><i class="bi bi-laptop me-1"></i> Product Demo</span></td>
                        <td><span class="fw-semibold text-navy">Tomorrow, 11:00 AM</span></td>
                        <td>Priya Patel</td>
                        <td><span class="badge bg-warning text-dark">Scheduled</span></td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-success"><i class="bi bi-check-lg"></i> Complete</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
