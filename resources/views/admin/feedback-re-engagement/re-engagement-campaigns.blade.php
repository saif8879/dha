@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Winback & Re-engagement Campaigns" 
    subtitle="Manage winback promotional campaigns for churned and inactive customer cohorts"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Feedback' => '#', 'Campaigns' => '#']"
>
    <x-slot:actions>
        <a href="/admin/feedback-re-engagement/create-campaign" class="btn btn-navy btn-sm"><i class="bi bi-plus-lg me-1"></i> New Winback Campaign</a>
    </x-slot:actions>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-arrow-counterclockwise me-2"></i>Active Winback Campaigns</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Campaign Name</th>
                        <th>Target Segment</th>
                        <th>Offer Type</th>
                        <th>Converted Customers</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><span class="fw-semibold text-navy">Q3 Lapsed Customer 20% Winback Offer</span></td>
                        <td>Lapsed VIP Accounts</td>
                        <td><span class="badge bg-light text-dark">20% Coupon Code</span></td>
                        <td><span class="badge bg-success">6 Converted (42% Rate)</span></td>
                        <td><span class="badge bg-success-subtle text-success border border-success-subtle">ACTIVE</span></td>
                        <td class="text-end">
                            <a href="/admin/feedback-re-engagement/campaign-customer-status" class="btn btn-sm btn-light border"><i class="bi bi-eye me-1"></i> Delivery Status</a>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
