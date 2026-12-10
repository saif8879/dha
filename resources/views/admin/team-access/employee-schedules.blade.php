@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Employee Schedules & Shifts" 
    subtitle="Configure weekly working rosters, coverage shifts, and operational support hours"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Team & Access' => '/admin/team-access/employee-list', 'Schedules' => '#']"
/>

<div class="card card-custom border-0 shadow-sm rounded-3 p-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h6 class="fw-bold text-navy mb-0"><i class="bi bi-calendar-week me-2 text-emerald"></i>Weekly Team Schedule (09:00 - 18:00 IST)</h6>
        <button class="btn btn-navy btn-sm"><i class="bi bi-plus-lg me-1"></i> Add Shift Schedule</button>
    </div>
    
    <div class="table-responsive">
        <table class="table table-bordered align-middle text-center mb-0">
            <thead class="table-light">
                <tr>
                    <th class="text-start">Employee</th>
                    <th>Mon</th>
                    <th>Tue</th>
                    <th>Wed</th>
                    <th>Thu</th>
                    <th>Fri</th>
                    <th>Sat</th>
                    <th>Sun</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="text-start fw-semibold text-navy">All Assigned Staff</td>
                    <td><span class="badge bg-success-subtle text-success">9AM - 6PM</span></td>
                    <td><span class="badge bg-success-subtle text-success">9AM - 6PM</span></td>
                    <td><span class="badge bg-success-subtle text-success">9AM - 6PM</span></td>
                    <td><span class="badge bg-success-subtle text-success">9AM - 6PM</span></td>
                    <td><span class="badge bg-success-subtle text-success">9AM - 6PM</span></td>
                    <td><span class="badge bg-secondary-subtle text-secondary">Off</span></td>
                    <td><span class="badge bg-secondary-subtle text-secondary">Off</span></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
@endsection
