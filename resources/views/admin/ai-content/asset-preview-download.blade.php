@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Asset Preview & High-Res Download" 
    subtitle="Inspect generated creative asset quality, copy text snippets, and download high-resolution files"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'AI Studio' => '/admin/ai-content/content-projects', 'Preview' => '#']"
>
    <x-slot:actions>
        <a href="/admin/ai-content/generated-assets" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Back to Gallery</a>
    </x-slot:actions>
</x-page-header>

<div class="row g-4">
    <div class="col-md-7">
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body p-4 text-center">
                <div class="bg-navy text-white p-5 rounded-3 mb-3 d-flex align-items-center justify-content-center" style="min-height: 350px;">
                    <div>
                        <i class="bi bi-sparkles display-3 text-warning mb-3 d-block"></i>
                        <h3 class="fw-bold text-white">Automate Your Business with Dhanode AI</h3>
                        <p class="text-white-50">Official WhatsApp Cloud API + Lead CRM Integration</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-5">
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-download me-2"></i>Download & Format Options</h6>
            </div>
            <div class="card-body p-4">
                <div class="mb-3">
                    <small class="text-muted d-block mb-1">Asset Format</small>
                    <span class="badge bg-light text-dark">PNG High-Resolution Image</span>
                </div>
                <div class="mb-3">
                    <small class="text-muted d-block mb-1">Dimensions</small>
                    <span class="fw-semibold text-navy">1080 x 1080 px (1:1 Aspect Ratio)</span>
                </div>
                <div class="mb-4">
                    <small class="text-muted d-block mb-1">Suggested Caption Copy</small>
                    <div class="p-3 bg-light rounded-3 border small">
                        "🚀 Transform your sales workflow with Dhanode AI! Automate lead responses over WhatsApp and close deals faster. Click link in bio to start your free 14-day trial! #AI #BusinessAutomation #SalesCRM"
                    </div>
                </div>

                <div class="d-grid gap-2">
                    <button class="btn btn-navy"><i class="bi bi-download me-1"></i> Download High-Res PNG (1080p)</button>
                    <button class="btn btn-outline-navy"><i class="bi bi-file-earmark-code me-1"></i> Copy Ad Copy Text</button>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
