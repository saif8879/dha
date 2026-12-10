@extends('layouts.admin')

@section('content')
<x-page-header 
    title="WhatsApp Account Health & Meta Sync" 
    subtitle="Monitor Meta Business Account health rating, daily messaging tier limits, and webhook connectivity status"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'WhatsApp' => '/admin/whatsapp/whatsapp-accounts', 'Health & Sync' => '#']"
>
    <x-slot:actions>
        <button class="btn btn-outline-navy btn-sm"><i class="bi bi-arrow-repeat me-1"></i> Sync Meta Status Now</button>
    </x-slot:actions>
</x-page-header>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <x-kpi-card title="Phone Number Status" value="CONNECTED" trend="Verified" icon="bi-check-circle" color="success" />
    </div>
    <div class="col-md-3">
        <x-kpi-card title="Quality Rating" value="GREEN (High)" trend="100% Score" icon="bi-shield-check" color="success" />
    </div>
    <div class="col-md-3">
        <x-kpi-card title="Messaging Tier Limit" value="10,000 / Day" trend="Tier 2 Account" icon="bi-chat-quote" color="primary" />
    </div>
    <div class="col-md-3">
        <x-kpi-card title="Webhook Sync" value="Healthy" trend="Latency 120ms" icon="bi-cpu" color="info" />
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-activity me-2"></i>Connected Phone Number Health Matrix</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Display Number</th>
                        <th>WABA ID</th>
                        <th>Quality Rating</th>
                        <th>Daily Limit</th>
                        <th>Webhook Delivery Rate</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <div class="fw-semibold text-navy">+91 98765 43210</div>
                            <small class="text-muted">Primary Business Channel</small>
                        </td>
                        <td><code class="text-dark">109283749182374</code></td>
                        <td><span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-circle-fill me-1"></i> GREEN (High Quality)</span></td>
                        <td><span class="fw-semibold">10,000 Unique Customers/Day</span></td>
                        <td><span class="badge bg-primary">99.8% Delivered</span></td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-light border"><i class="bi bi-arrow-repeat me-1"></i> Re-Sync</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
