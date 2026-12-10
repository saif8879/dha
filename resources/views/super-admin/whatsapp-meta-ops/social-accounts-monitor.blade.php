@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Global Meta Social Accounts Monitor</h4>
        <p class="text-muted small mb-0">Connected Facebook Pages & Instagram Business profiles across all tenant accounts</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Facebook Page / IG Profile</th>
                        <th>Tenant Business</th>
                        <th>Page ID</th>
                        <th>Token Expiry</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-semibold text-navy"><i class="bi bi-facebook text-primary me-2"></i> Dhanode Tech Official Page</td>
                        <td>Dhanode AI Corp</td>
                        <td><code>1029384756</code></td>
                        <td>58 Days Remaining</td>
                        <td><span class="badge bg-success">CONNECTED</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
