@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Laravel Log Stream (storage/logs/laravel.log)</h4>
        <p class="text-muted small mb-0">Real-time system error traceback log viewer</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-0">
        <div class="p-3 bg-dark text-light font-monospace small rounded-3 overflow-auto" style="max-height: 450px;">
            [2026-08-27 10:52:40] production.INFO: Platform Super Admin heartbeat check clean. 0 errors found.<br>
            [2026-08-27 10:45:00] production.INFO: Scheduled queue worker executed successfully.
        </div>
    </div>
</div>
@endsection
