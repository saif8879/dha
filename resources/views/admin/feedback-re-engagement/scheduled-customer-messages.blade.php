@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Scheduled Outbound Messages Queue" 
    subtitle="View upcoming automated greetings, campaign dispatches, and scheduled follow-up reminders"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Feedback' => '#', 'Scheduled Messages' => '#']"
>
</x-page-header>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <x-kpi-card title="Scheduled for Today" value="12 Messages" trend="09:00 AM Dispatch" icon="bi-clock" color="primary" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="This Week Queue" value="48 Messages" trend="On Track" icon="bi-calendar-check" color="success" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="Failed Dispatch Queue" value="0 Errors" trend="100% Clean" icon="bi-shield-check" color="info" />
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-calendar-event me-2"></i>Outbound Message Queue</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Recipient Customer</th>
                        <th>Message Title / Type</th>
                        <th>Scheduled Dispatch Date</th>
                        <th>Channel</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <div class="fw-semibold text-navy">Rahul Sharma</div>
                            <small class="text-muted">+91 9876543210</small>
                        </td>
                        <td>Birthday Celebration Greeting</td>
                        <td>Tomorrow, 09:00 AM</td>
                        <td><span class="badge bg-light text-dark"><i class="bi bi-whatsapp text-success me-1"></i> WhatsApp</span></td>
                        <td><span class="badge bg-warning text-dark">Scheduled</span></td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-light border text-danger"><i class="bi bi-x-circle me-1"></i> Cancel</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
