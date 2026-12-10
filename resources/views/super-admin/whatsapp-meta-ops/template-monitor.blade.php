@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Global WhatsApp Template Monitor</h4>
        <p class="text-muted small mb-0">Platform audit of Meta template submissions, approval rate, and rejection reasons</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Template Name</th>
                        <th>Tenant Business</th>
                        <th>Category</th>
                        <th>Language</th>
                        <th>Meta Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-semibold text-navy">festive_offer_v2</td>
                        <td>Dhanode AI Corp</td>
                        <td>MARKETING</td>
                        <td>en_US</td>
                        <td><span class="badge bg-success">APPROVED</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
