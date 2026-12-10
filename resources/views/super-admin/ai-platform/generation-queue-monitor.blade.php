@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">AI Asset Generation Queue Monitor</h4>
        <p class="text-muted small mb-0">Real-time status of async image and video generation jobs processing on GPU workers</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0 font-monospace small">
                <thead class="table-light">
                    <tr>
                        <th>Job ID</th>
                        <th>Tenant</th>
                        <th>Asset Type</th>
                        <th>GPU Node</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><code>job_gen_8812</code></td>
                        <td>Dhanode AI Corp</td>
                        <td>Flux 1.1 Image</td>
                        <td>gpu-worker-04</td>
                        <td><span class="badge bg-success">COMPLETED</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
