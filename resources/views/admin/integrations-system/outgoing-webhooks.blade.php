@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Outgoing Webhooks Manager" 
    subtitle="Configure real-time outgoing HTTP Webhook endpoints triggered on lead creation or status changes"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Integrations' => '/admin/integrations-system/integration-connections', 'Outgoing Webhooks' => '#']"
>
    <x-slot:actions>
        <button class="btn btn-navy btn-sm" data-bs-toggle="modal" data-bs-target="#newWebhookModal"><i class="bi bi-plus-lg me-1"></i> Add Webhook Endpoint</button>
    </x-slot:actions>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-cloud-upload me-2"></i>Configured Outgoing Webhooks</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Target Payload URL</th>
                        <th>Subscribed Event</th>
                        <th>Secret Signing Token</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><code>https://api.external-crm.com/webhooks/dhanode</code></td>
                        <td><span class="badge bg-light text-dark">lead.created</span></td>
                        <td><code>whsec_987123...</code></td>
                        <td><span class="badge bg-success-subtle text-success border border-success-subtle">ACTIVE</span></td>
                        <td class="text-end">
                            <a href="/admin/integrations-system/webhook-deliveries" class="btn btn-sm btn-light border"><i class="bi bi-eye"></i> Log Deliveries</a>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
