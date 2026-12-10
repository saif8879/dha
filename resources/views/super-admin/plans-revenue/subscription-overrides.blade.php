@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Super Admin Subscription Overrides</h4>
        <p class="text-muted small mb-0">Manually grant complimentary plan extensions, custom billing cycles, or VIP discounts</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4">
        <form action="#" method="POST">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Target Business Tenant</label>
                    <select name="tenant_id" class="form-select">
                        <option value="1">Dhanode AI Corp (Tenant #1)</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Extend Renewal Date By</label>
                    <select name="extension" class="form-select">
                        <option value="30">30 Days Complimentary</option>
                        <option value="90">90 Days Complimentary</option>
                        <option value="365">1 Year Free VIP License</option>
                    </select>
                </div>
            </div>
            <div class="d-flex justify-content-end pt-3 border-top">
                <button type="submit" class="btn btn-primary"><i class="bi bi-gift me-1"></i> Apply Subscription Override</button>
            </div>
        </form>
    </div>
</div>
@endsection
