@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Global GST & Tax Liability Reports</h4>
        <p class="text-muted small mb-0">Generate monthly GSTR-1 and GSTR-3B tax compliance export files for government filing</p>
    </div>
    <button class="btn btn-primary btn-sm"><i class="bi bi-file-earmark-spreadsheet me-1"></i> Export GSTR-1 Excel</button>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4 text-center">
        <div class="p-5 bg-light rounded-3 border">
            <i class="bi bi-file-earmark-text text-primary display-3 mb-2 d-block"></i>
            <h5 class="fw-bold text-navy">August 2026 Tax Summary Ready</h5>
            <p class="text-muted mb-0">Total IGST & CGST collected: <strong>₹1,24,182.00</strong> across 84 paid tenant invoices.</p>
        </div>
    </div>
</div>
@endsection
