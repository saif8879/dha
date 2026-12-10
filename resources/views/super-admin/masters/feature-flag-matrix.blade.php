@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Global Feature Flag & Beta Release Matrix</h4>
        <p class="text-muted small mb-0">System-wide feature flag defaults for upcoming platform feature releases</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Feature Key</th>
                        <th>Feature Description</th>
                        <th>Global Default</th>
                        <th>Tenant Overrides</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><code>feature_ai_video_v2</code></td>
                        <td>AI Sora Video Generation Studio</td>
                        <td><span class="badge bg-secondary">DISABLED</span></td>
                        <td><span class="badge bg-primary">3 VIP Tenants Enabled</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
