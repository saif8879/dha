@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Inactive Customer Segments" 
    subtitle="Audience segments grouped by inactivity duration (>60 days, >90 days, lapsed VIPs)"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Feedback' => '#', 'Segments' => '#']"
>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-people me-2"></i>Inactive Customer Cohorts</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Cohort Name</th>
                        <th>Inactivity Filter</th>
                        <th>Customer Count</th>
                        <th>Target Action</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-semibold text-navy">Lapsed VIP Accounts</td>
                        <td>Spend > 50k & No order > 60 days</td>
                        <td><span class="badge bg-warning text-dark">14 Customers</span></td>
                        <td><a href="/admin/feedback-re-engagement/create-campaign" class="btn btn-sm btn-navy">Launch Winback Campaign</a></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
