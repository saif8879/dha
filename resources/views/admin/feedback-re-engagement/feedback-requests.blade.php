@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Feedback Survey Dispatch Queue" 
    subtitle="Log of automated WhatsApp & Email survey dispatches sent to customers"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Feedback' => '/admin/feedback-re-engagement/feedback-forms', 'Requests' => '#']"
>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-send me-2"></i>Survey Dispatch Log</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Customer Name</th>
                        <th>Survey Title</th>
                        <th>Channel</th>
                        <th>Sent Time</th>
                        <th>Response Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <div class="fw-semibold text-navy">Rahul Sharma</div>
                            <small class="text-muted">+91 9876543210</small>
                        </td>
                        <td>Post-Service CSAT Survey</td>
                        <td><span class="badge bg-light text-dark"><i class="bi bi-whatsapp text-success me-1"></i> WhatsApp</span></td>
                        <td>Today, 11:30 AM</td>
                        <td><span class="badge bg-success">Responded (5 Stars)</span></td>
                        <td class="text-end">
                            <a href="/admin/feedback-re-engagement/feedback-response-details/1" class="btn btn-sm btn-light border"><i class="bi bi-eye"></i> View</a>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
