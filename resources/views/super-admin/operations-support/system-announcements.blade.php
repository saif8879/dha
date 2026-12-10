@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Global Broadcast System Announcements</h4>
        <p class="text-muted small mb-0">Publish platform-wide alert banners to tenant admin dashboards (Feature release, scheduled downtime)</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4">
        <form action="#" method="POST">
            @csrf
            <div class="mb-3">
                <label class="form-label fw-semibold">Announcement Banner Title</label>
                <input type="text" class="form-control" placeholder="e.g. Scheduled System Maintenance on Sunday 2:00 AM IST" required>
            </div>
            <div class="mb-3">
                <label class="form-label fw-semibold">Banner Type</label>
                <select class="form-select">
                    <option value="info">Info Notice (Blue)</option>
                    <option value="warning">Maintenance Warning (Yellow)</option>
                    <option value="success">Feature Release (Green)</option>
                </select>
            </div>
            <button type="submit" class="btn btn-primary"><i class="bi bi-broadcast me-1"></i> Broadcast Announcement</button>
        </form>
    </div>
</div>
@endsection
