@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Super Admin Credit Allocation Override</h4>
        <p class="text-muted small mb-0">Manually grant promotional bonus credits to any tenant credit wallet</p>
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
                    <label class="form-label fw-semibold">Bonus Credits Amount</label>
                    <input type="number" name="credits" class="form-control" placeholder="1000" required>
                </div>
            </div>
            <div class="d-flex justify-content-end pt-3 border-top">
                <button type="submit" class="btn btn-primary"><i class="bi bi-plus-circle me-1"></i> Allocate Bonus Credits</button>
            </div>
        </form>
    </div>
</div>
@endsection
