@extends('layouts.admin')

@section('content')
<x-page-header 
    title="System Integration Connections" 
    subtitle="Connect third-party apps like Zapier, Google Sheets, Shopify, WooCommerce, and Custom Webhooks"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Integrations' => '#', 'Connections' => '#']"
>
    <x-slot:actions>
        <a href="/admin/integrations-system/connect-integration" class="btn btn-navy btn-sm"><i class="bi bi-plus-lg me-1"></i> Add Integration</a>
    </x-slot:actions>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-plug me-2"></i>Connected Third-Party Apps</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Integration App</th>
                        <th>Connection Type</th>
                        <th>Last Synced</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <div class="fw-semibold text-navy"><i class="bi bi-file-earmark-spreadsheet text-success me-2"></i> Google Sheets Lead Auto-Export</div>
                        </td>
                        <td><span class="badge bg-light text-dark">OAuth 2.0</span></td>
                        <td>10 mins ago</td>
                        <td><span class="badge bg-success-subtle text-success border border-success-subtle">CONNECTED</span></td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-light border"><i class="bi bi-gear"></i> Config</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
