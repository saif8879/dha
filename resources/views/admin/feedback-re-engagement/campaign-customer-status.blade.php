@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Campaign Customer Delivery & Conversion Status" 
    subtitle="Track individual customer message delivery, link clicks, and winback coupon redemptions"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Feedback' => '/admin/feedback-re-engagement/re-engagement-campaigns', 'Customer Status' => '#']"
>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-people me-2"></i>Target Customer Campaign Progress</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Customer Name</th>
                        <th>WhatsApp Status</th>
                        <th>Offer Redirection</th>
                        <th>Converted Order</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <div class="fw-semibold text-navy">Sanjay Verma</div>
                            <small class="text-muted">+91 98765 11223</small>
                        </td>
                        <td><span class="badge bg-success">Delivered & Read</span></td>
                        <td><span class="badge bg-info text-dark">Clicked Link</span></td>
                        <td><span class="badge bg-success">Order #4092 Placed</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
