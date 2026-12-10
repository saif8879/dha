@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Meta Ad Lead Ingestion Failures</h4>
        <p class="text-muted small mb-0">Audit log of Facebook leadgen webhook delivery failures and unmapped field errors</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0 font-monospace small">
                <thead class="table-light">
                    <tr>
                        <th>Timestamp</th>
                        <th>Tenant</th>
                        <th>Form ID</th>
                        <th>Error Description</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>10:14 AM</td>
                        <td>Dhanode AI Corp</td>
                        <td><code>form_887123</code></td>
                        <td>Unmapped custom question field 'preferred_location'</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
