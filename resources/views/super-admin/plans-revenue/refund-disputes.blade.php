@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Payment Refund & Chargeback Disputes</h4>
        <p class="text-muted small mb-0">Process subscription refund requests and handle gateway chargeback claims</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Dispute ID</th>
                        <th>Tenant Business</th>
                        <th>Amount Requested</th>
                        <th>Gateway</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><span class="badge bg-light text-dark font-monospace">DSP-9812</span></td>
                        <td class="fw-semibold text-navy">Luxe Salon Labs</td>
                        <td>₹4,999.00</td>
                        <td>Razorpay</td>
                        <td><span class="badge bg-warning text-dark">PENDING REVIEW</span></td>
                        <td class="text-end"><button class="btn btn-sm btn-primary">Review Claim</button></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
