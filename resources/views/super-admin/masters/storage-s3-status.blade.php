@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">AWS S3 Cloud Object Storage Telemetry</h4>
        <p class="text-muted small mb-0">Bucket capacity, object counts, and CDN bandwidth consumption</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4 text-center">
        <div class="p-5 bg-light rounded-3 border">
            <i class="bi bi-cloud-arrow-up text-info display-3 mb-2 d-block"></i>
            <h5 class="fw-bold text-navy">S3 Bucket: <code>dhanode-media-production</code></h5>
            <p class="text-muted mb-0">Total Objects: <strong>14,280 files</strong> • Storage used: <strong>48.2 GB</strong>.</p>
        </div>
    </div>
</div>
@endsection
