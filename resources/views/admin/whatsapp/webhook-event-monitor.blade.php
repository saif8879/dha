@extends('layouts.admin')

@section('content')
<x-page-header 
    title="WhatsApp Webhook Event Monitor" 
    subtitle="Live Meta Graph API webhook event payload logger, delivery status callbacks, and read receipts"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'WhatsApp' => '/admin/whatsapp/whatsapp-inbox', 'Webhook Monitor' => '#']"
>
    <x-slot:actions>
        <button class="btn btn-outline-navy btn-sm"><i class="bi bi-arrow-repeat me-1"></i> Live Stream Refresh</button>
    </x-slot:actions>
</x-page-header>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <x-kpi-card title="Webhooks Received Today" value="1,420 Events" trend="100% Success" icon="bi-cloud-download" color="success" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="Failed / Retry Payload" value="0 Errors" trend="Zero Downtime" icon="bi-shield-check" color="primary" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="Avg Processing Time" value="45 ms" trend="Ultra Fast" icon="bi-speedometer2" color="info" />
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-terminal me-2"></i>Incoming Meta Webhook Log Feed</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0 font-monospace small">
                <thead class="table-light">
                    <tr>
                        <th>Timestamp</th>
                        <th>Event Type</th>
                        <th>WABA Phone ID</th>
                        <th>Payload Summary</th>
                        <th>HTTP Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>10:35:12 AM</td>
                        <td><span class="badge bg-primary">messages.inbound</span></td>
                        <td>102938475610293</td>
                        <td>Text msg from +919876543210: "Can we schedule a demo..."</td>
                        <td><span class="badge bg-success">200 OK</span></td>
                    </tr>
                    <tr>
                        <td>10:32:05 AM</td>
                        <td><span class="badge bg-info text-dark">messages.read</span></td>
                        <td>102938475610293</td>
                        <td>Message ID wamid.HBgL... marked READ by recipient</td>
                        <td><span class="badge bg-success">200 OK</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
