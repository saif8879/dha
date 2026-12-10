@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Countries & Currencies Master</h4>
        <p class="text-muted small mb-0">Supported billing currencies, country dial codes, and tax rates</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Country</th>
                        <th>Dial Code</th>
                        <th>Currency Code</th>
                        <th>Symbol</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-semibold text-navy">India</td>
                        <td>+91</td>
                        <td>INR</td>
                        <td>₹</td>
                        <td><span class="badge bg-success">PRIMARY</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
