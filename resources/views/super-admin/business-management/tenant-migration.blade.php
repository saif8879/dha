@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Tenant Database Migration Tools</h4>
        <p class="text-muted small mb-0">Migrate tenant business data between database shards or regional cloud clusters</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4">
        <form action="#" method="POST">
            @csrf
            <div class="mb-3">
                <label class="form-label fw-semibold">Target Business Tenant</label>
                <select name="tenant_id" class="form-select">
                    <option value="1">Dhanode AI Corp (Tenant #1)</option>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">Destination Database Cluster</label>
                <select name="cluster" class="form-select">
                    <option value="ap-south-1a">Asia-Pacific South (Mumbai Primary)</option>
                    <option value="ap-south-1b">Asia-Pacific South (Mumbai Secondary)</option>
                </select>
            </div>
            <div class="d-flex justify-content-end pt-3 border-top">
                <button type="submit" class="btn btn-primary"><i class="bi bi-arrow-repeat me-1"></i> Start Tenant Data Migration</button>
            </div>
        </form>
    </div>
</div>
@endsection
