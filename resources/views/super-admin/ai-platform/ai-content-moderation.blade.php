@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">AI Safety & Content Moderation Audit</h4>
        <p class="text-muted small mb-0">Flagged prompt generations, NSFW safety filter triggers, and policy compliance logs</p>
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
                        <th>Flagged Category</th>
                        <th>Action Taken</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>08:30 AM</td>
                        <td>Demo Business</td>
                        <td><span class="badge bg-warning text-dark">Hate / Misinformation Filter</span></td>
                        <td><span class="badge bg-danger">BLOCKED</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
