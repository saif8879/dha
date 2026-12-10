@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Webhook Delivery & Retry Logs" 
    subtitle="Monitor HTTP POST delivery attempts, response status codes, and retry queue"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Integrations' => '/admin/integrations-system/outgoing-webhooks', 'Deliveries' => '#']"
>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-arrow-repeat me-2"></i>Webhook Dispatch History</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0 font-monospace small">
                <thead class="table-light">
                    <tr>
                        <th>Timestamp</th>
                        <th>Target URL</th>
                        <th>Event</th>
                        <th>HTTP Status</th>
                        <th>Latency</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>10:44 AM</td>
                        <td>https://api.external-crm.com/webhooks/dhanode</td>
                        <td>lead.created</td>
                        <td><span class="badge bg-success">200 OK</span></td>
                        <td>145 ms</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
