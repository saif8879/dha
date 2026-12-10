@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Global Credit Packages Master</h4>
        <p class="text-muted small mb-0">Configure public credit top-up packs (500, 2500, 10,000 credits) and per-credit pricing</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Package Title</th>
                        <th>Credit Count</th>
                        <th>Price (INR)</th>
                        <th>Effective Rate</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-semibold text-navy">Pro Pack</td>
                        <td>2,500 Credits</td>
                        <td>₹4,999</td>
                        <td>₹1.99 / credit</td>
                        <td><span class="badge bg-success">ACTIVE</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
