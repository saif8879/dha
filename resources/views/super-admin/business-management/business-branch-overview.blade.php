@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Tenant Multi-Branch Overview</h4>
        <p class="text-muted small mb-0">Platform audit of physical branch locations configured across all business tenants</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Tenant Business</th>
                        <th>Branch Name</th>
                        <th>City / Location</th>
                        <th>Assigned Staff</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-semibold text-navy">Dhanode AI Corp</td>
                        <td>Mumbai HQ Branch</td>
                        <td>Mumbai, India</td>
                        <td>12 Staff Members</td>
                        <td><span class="badge bg-success">ACTIVE</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
