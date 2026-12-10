@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Credit Burn Rate & AI Consumption Analytics</h4>
        <p class="text-muted small mb-0">Platform-wide daily credit burn velocity across Image AI, Video AI, and RAG Knowledge Querying</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4 text-center">
        <div class="p-5 bg-light rounded-3 border">
            <i class="bi bi-fire text-danger display-3 mb-2 d-block"></i>
            <h5 class="fw-bold text-navy">Daily Credit Burn Velocity</h5>
            <p class="text-muted mb-0">Platform average burn rate: <strong>1,420 Credits / day</strong>.</p>
        </div>
    </div>
</div>
@endsection
