@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Connect New Integration" 
    subtitle="Choose third-party CRM, e-commerce platform, or automation tool to connect"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Integrations' => '/admin/integrations-system/integration-connections', 'Connect' => '#']"
>
    <x-slot:actions>
        <a href="/admin/integrations-system/integration-connections" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Back to Hub</a>
    </x-slot:actions>
</x-page-header>

<div class="row g-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-3 text-center p-4">
            <i class="bi bi-file-earmark-spreadsheet text-success display-4 mb-2"></i>
            <h5 class="fw-bold text-navy">Google Sheets</h5>
            <p class="text-muted small mb-3">Sync leads automatically to live Google Sheet rows.</p>
            <button class="btn btn-outline-navy btn-sm">Connect Google Sheets</button>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-3 text-center p-4">
            <i class="bi bi-lightning text-warning display-4 mb-2"></i>
            <h5 class="fw-bold text-navy">Zapier</h5>
            <p class="text-muted small mb-3">Connect Dhanode AI to 5000+ apps on Zapier.</p>
            <button class="btn btn-outline-navy btn-sm">Connect Zapier</button>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-3 text-center p-4">
            <i class="bi bi-bag text-primary display-4 mb-2"></i>
            <h5 class="fw-bold text-navy">Shopify</h5>
            <p class="text-muted small mb-3">Sync Shopify orders & abandoned cart WhatsApp reminders.</p>
            <button class="btn btn-outline-navy btn-sm">Connect Shopify</button>
        </div>
    </div>
</div>
@endsection
