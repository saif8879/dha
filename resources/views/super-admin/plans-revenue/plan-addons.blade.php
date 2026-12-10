@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Plan Add-Ons & Standalone Upgrades</h4>
        <p class="text-muted small mb-0">Configure standalone add-ons like Extra User Seats, Additional WhatsApp Channels, and Custom Vector Databases</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Add-on Module</th>
                        <th>Price Unit</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-semibold text-navy">Extra User Seat Pack (+5 Seats)</td>
                        <td>₹2,499 / mo</td>
                        <td><span class="badge bg-success">ACTIVE</span></td>
                        <td class="text-end"><button class="btn btn-sm btn-light border"><i class="bi bi-pencil"></i></button></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
