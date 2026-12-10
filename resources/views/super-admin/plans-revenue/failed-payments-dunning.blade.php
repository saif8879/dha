@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Failed Payments & Smart Dunning Queue</h4>
        <p class="text-muted small mb-0">Automated retry schedule and payment warning emails for failed auto-renewals</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Tenant Business</th>
                        <th>Subscription Plan</th>
                        <th>Failed Amount</th>
                        <th>Retry Count</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-semibold text-navy">Apex Auto Solutions</td>
                        <td>Growth Plan</td>
                        <td>₹14,999.00</td>
                        <td><span class="badge bg-warning text-dark">Retry #2 of 4</span></td>
                        <td><span class="badge bg-danger">PAYMENT_FAILED</span></td>
                        <td class="text-end"><button class="btn btn-sm btn-outline-primary"><i class="bi bi-arrow-repeat me-1"></i> Force Retry</button></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
