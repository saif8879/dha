@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Global Subscription Plans Master</h4>
        <p class="text-muted small mb-0">Configure Starter, Growth, and Enterprise subscription tiers, pricing, and limits</p>
    </div>
    <a href="/super-admin/plans-revenue/create-edit-plan" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1"></i> Create Subscription Plan</a>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Plan Name</th>
                        <th>Monthly Price</th>
                        <th>Annual Price</th>
                        <th>Active Subscriptions</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-semibold text-navy">Growth Plan</td>
                        <td>₹14,999 / mo</td>
                        <td>₹1,43,990 / yr</td>
                        <td><span class="badge bg-primary">42 Tenants</span></td>
                        <td><span class="badge bg-success">ACTIVE</span></td>
                        <td class="text-end"><button class="btn btn-sm btn-light border"><i class="bi bi-pencil"></i></button></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
