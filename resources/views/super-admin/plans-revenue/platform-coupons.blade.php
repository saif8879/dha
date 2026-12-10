@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Platform Promo Coupons Master</h4>
        <p class="text-muted small mb-0">Create global discount promo codes for new tenant onboarding and marketing promotions</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Coupon Code</th>
                        <th>Discount Value</th>
                        <th>Max Redemptions</th>
                        <th>Expiry Date</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><span class="badge bg-light text-dark font-monospace fw-bold">LAUNCH2026</span></td>
                        <td>20% OFF Subscription</td>
                        <td>100 Redemptions</td>
                        <td>31 Dec 2026</td>
                        <td><span class="badge bg-success">ACTIVE</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
