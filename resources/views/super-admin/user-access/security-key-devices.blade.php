@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Hardware Security Key Devices (FIDO2 / WebAuthn)</h4>
        <p class="text-muted small mb-0">Manage registered YubiKey and WebAuthn hardware security keys for Super Admin MFA</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0 font-monospace small">
                <thead class="table-light">
                    <tr>
                        <th>Device Name</th>
                        <th>Type</th>
                        <th>Registered Date</th>
                        <th>Last Used</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-semibold text-navy">Primary YubiKey 5 NFC</td>
                        <td>Hardware Security Key</td>
                        <td>10 Jan 2026</td>
                        <td>Today, 09:12 AM</td>
                        <td class="text-end"><button class="btn btn-sm btn-light text-danger border"><i class="bi bi-trash"></i></button></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
