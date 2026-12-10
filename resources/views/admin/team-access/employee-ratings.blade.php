@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Employee CSAT & Ratings" 
    subtitle="Review customer satisfaction scores, agent reviews, and post-service feedback"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Team & Access' => '/admin/team-access/employee-list', 'Ratings' => '#']"
/>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <x-kpi-card title="Overall CSAT Score" value="4.8 / 5.0" icon="bi-star-fill" color="warning" trend="Excellent" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="Total Ratings Received" value="312" icon="bi-chat-heart" color="emerald" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="5-Star Reviews" value="91.4%" icon="bi-hand-thumbs-up-fill" color="primary" />
    </div>
</div>

<div class="card card-custom border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3 border-bottom">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-stars me-2 text-warning"></i>Recent Customer Reviews for Staff</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Staff Member</th>
                        <th>Rating</th>
                        <th>Customer Comment</th>
                        <th class="text-end pe-4">Date</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="ps-4 fw-semibold text-navy">Nitesh Kumar</td>
                        <td>
                            <span class="text-warning">
                                <i class="bi bi-star-fill"></i>
                                <i class="bi bi-star-fill"></i>
                                <i class="bi bi-star-fill"></i>
                                <i class="bi bi-star-fill"></i>
                                <i class="bi bi-star-fill"></i>
                            </span>
                            <span class="fw-bold ms-1 text-dark">5.0</span>
                        </td>
                        <td class="small text-muted">"Very fast response on WhatsApp and solved my query immediately!"</td>
                        <td class="text-end pe-4 text-muted small">Today</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
