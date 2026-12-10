@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Create / Edit Subscription Plan</h4>
        <p class="text-muted small mb-0">Set pricing tiers, WhatsApp message allowances, AI generation credits, and seat limits</p>
    </div>
    <a href="/super-admin/plans-revenue/plans-master" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Back to Plans</a>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4">
        <form action="#" method="POST">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Plan Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" placeholder="e.g. Growth Plan" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Monthly Price (INR) <span class="text-danger">*</span></label>
                    <input type="number" name="price_monthly" class="form-control" placeholder="14999" required>
                </div>
            </div>
            <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                <a href="/super-admin/plans-revenue/plans-master" class="btn btn-light">Cancel</a>
                <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i> Save Plan Config</button>
            </div>
        </form>
    </div>
</div>
@endsection
