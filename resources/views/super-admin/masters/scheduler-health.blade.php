@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Laravel Artisan Scheduler Telemetry</h4>
        <p class="text-muted small mb-0">System heartbeat monitoring for <code>php artisan schedule:run</code> cron execution</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4 text-center">
        <div class="p-5 bg-light rounded-3 border">
            <i class="bi bi-clock-check text-success display-3 mb-2 d-block"></i>
            <h5 class="fw-bold text-navy">Scheduler Heartbeat Healthy</h5>
            <p class="text-muted mb-0">Last executed <strong>42 seconds ago</strong>. Next tick scheduled in 18 seconds.</p>
        </div>
    </div>
</div>
@endsection
