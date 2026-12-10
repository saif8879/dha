@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Customer Segments & Groups" 
    subtitle="Create dynamic audience segments based on total spent, purchase frequency, or active status"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Customers' => '/admin/customers/customer-list', 'Segments' => '#']"
>
    <x-slot:actions>
        <button class="btn btn-navy btn-sm" data-bs-toggle="modal" data-bs-target="#newSegmentModal"><i class="bi bi-plus-lg me-1"></i> Build New Segment</button>
    </x-slot:actions>
</x-page-header>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <x-kpi-card title="VIP High Spend" value="48 Customers" trend="LTV > ₹50,000" icon="bi-star-fill" color="warning" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="Repeat Buyers" value="124 Customers" trend="> 3 Services" icon="bi-arrow-repeat" color="success" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="At Risk / Inactive" value="19 Customers" trend="No order > 90 days" icon="bi-exclamation-octagon" color="danger" />
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-pie-chart me-2"></i>Active Customer Segments</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Segment Name</th>
                        <th>Filter Criteria</th>
                        <th>Total Audience</th>
                        <th>Target Action</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <div class="fw-semibold text-navy"><i class="bi bi-star-fill text-warning me-2"></i> VIP Gold Tier</div>
                        </td>
                        <td><span class="badge bg-light text-dark">Lifetime Spend >= ₹50,000</span></td>
                        <td><span class="badge bg-success">48 Customers</span></td>
                        <td><a href="/admin/whatsapp/whatsapp-inbox" class="btn btn-sm btn-outline-success"><i class="bi bi-whatsapp"></i> Broadcast Message</a></td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-light border"><i class="bi bi-pencil"></i></button>
                            <button class="btn btn-sm btn-light border text-danger"><i class="bi bi-trash"></i></button>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <div class="fw-semibold text-navy"><i class="bi bi-exclamation-triangle text-danger me-2"></i> Inactive Re-engagement</div>
                        </td>
                        <td><span class="badge bg-light text-dark">Last Service > 90 days ago</span></td>
                        <td><span class="badge bg-danger">19 Customers</span></td>
                        <td><a href="/admin/whatsapp/whatsapp-inbox" class="btn btn-sm btn-outline-success"><i class="bi bi-whatsapp"></i> Send Winback Offer</a></td>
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
