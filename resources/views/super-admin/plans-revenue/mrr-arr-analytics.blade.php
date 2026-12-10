@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">MRR / ARR Churn & Expansion Analytics</h4>
        <p class="text-muted small mb-0">Deconstruct Net New MRR, Expansion MRR, Churn Rate, and Average Revenue Per Account (ARPA)</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4 text-center">
        <div class="p-5 bg-light rounded-3 border">
            <i class="bi bi-bar-chart-line text-success display-3 mb-2 d-block"></i>
            <h5 class="fw-bold text-navy">MRR Growth Engine Active</h5>
            <p class="text-muted mb-0">Net Monthly Recurring Revenue growth rate is currently <strong>18.4% month-over-month</strong>.</p>
        </div>
    </div>
</div>
@endsection
