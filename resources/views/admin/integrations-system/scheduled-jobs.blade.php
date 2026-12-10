@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Scheduled Jobs & Queue Worker Monitor" 
    subtitle="Monitor background Laravel artisan queue workers, scheduled cron jobs, and task execution timers"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Integrations' => '#', 'Scheduled Jobs' => '#']"
>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-clock-history me-2"></i>Active Scheduled Cron Tasks</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0 font-monospace small">
                <thead class="table-light">
                    <tr>
                        <th>Job Command</th>
                        <th>Frequency</th>
                        <th>Last Executed</th>
                        <th>Next Run</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><code>whatsapp:process-queue</code></td>
                        <td>Every Minute (* * * * *)</td>
                        <td>10:44 AM</td>
                        <td>10:45 AM</td>
                        <td><span class="badge bg-success">ACTIVE</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
