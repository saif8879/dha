@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Database Backup & Disaster Recovery</h4>
        <p class="text-muted small mb-0">Automated daily MySQL database snapshots saved securely to S3 Glacier storage</p>
    </div>
    <button class="btn btn-primary btn-sm"><i class="bi bi-cloud-arrow-up me-1"></i> Trigger Instant Snapshot</button>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0 font-monospace small">
                <thead class="table-light">
                    <tr>
                        <th>Snapshot File Name</th>
                        <th>File Size</th>
                        <th>Timestamp</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-semibold text-navy">dhanode_db_backup_2026_08_27.sql.gz</td>
                        <td>482.5 MB</td>
                        <td>Today, 03:00 AM</td>
                        <td><span class="badge bg-success">VERIFIED</span></td>
                        <td class="text-end"><button class="btn btn-sm btn-light border"><i class="bi bi-download"></i></button></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
