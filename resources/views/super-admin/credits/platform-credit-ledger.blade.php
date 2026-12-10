@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Global Platform Credit Ledger</h4>
        <p class="text-muted small mb-0">System-wide ledger tracking AI generation image/video credit burns and WhatsApp utility deductions</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0 font-monospace small">
                <thead class="table-light">
                    <tr>
                        <th>Timestamp</th>
                        <th>Tenant Business</th>
                        <th>Module Feature</th>
                        <th>Credits Deducted</th>
                        <th>Remaining Balance</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>10:48 AM</td>
                        <td>Dhanode AI Corp</td>
                        <td>AI Video Generation (Sora 1.0)</td>
                        <td class="fw-bold text-danger">- 10 Credits</td>
                        <td>480 Credits</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
