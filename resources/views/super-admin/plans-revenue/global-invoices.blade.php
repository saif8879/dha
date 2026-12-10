@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Global Tax Invoices Directory</h4>
        <p class="text-muted small mb-0">Platform audit of all issued GST tax invoices for tenant subscriptions and credit top-ups</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Invoice Ref</th>
                        <th>Tenant Business</th>
                        <th>Subtotal</th>
                        <th>GST (18%)</th>
                        <th>Total Paid</th>
                        <th class="text-end">Download</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><span class="badge bg-light text-dark font-monospace">INV-2026-0812</span></td>
                        <td class="fw-semibold text-navy">Dhanode AI Corp</td>
                        <td>₹4,236.44</td>
                        <td>₹762.56</td>
                        <td><span class="fw-bold text-success">₹4,999.00</span></td>
                        <td class="text-end"><button class="btn btn-sm btn-light border"><i class="bi bi-download"></i></button></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
