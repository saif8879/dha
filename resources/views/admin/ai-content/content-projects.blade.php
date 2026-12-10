@extends('layouts.admin')

@section('content')
<x-page-header 
    title="AI Content Creation Projects" 
    subtitle="Manage social media ad campaigns, AI visual banners, and marketing copy generation projects"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'AI Studio' => '#', 'Projects' => '#']"
>
    <x-slot:actions>
        <a href="/admin/ai-content/create-content-project" class="btn btn-navy btn-sm"><i class="bi bi-plus-lg me-1"></i> New Content Project</a>
    </x-slot:actions>
</x-page-header>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <x-kpi-card title="Active Campaigns" value="12 Projects" trend="On Track" icon="bi-folder2-open" color="primary" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="Generated Assets" value="142 Creatives" trend="Images & Copy" icon="bi-grid" color="success" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="AI Studio Credits" value="480 Remaining" trend="Pro Plan" icon="bi-lightning-charge" color="warning" />
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-collection me-2"></i>Marketing Content Projects</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Project Name</th>
                        <th>Target Platform</th>
                        <th>Generated Assets</th>
                        <th>Created Date</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <div class="fw-semibold text-navy">Festival Festive Promo 2026</div>
                            <small class="text-muted">Instagram Posts + Meta Ad Banners</small>
                        </td>
                        <td><span class="badge bg-light text-dark"><i class="bi bi-instagram text-danger me-1"></i> Instagram</span></td>
                        <td><span class="badge bg-success">18 Assets</span></td>
                        <td>12 Jan 2026</td>
                        <td class="text-end">
                            <a href="/admin/ai-content/generated-assets" class="btn btn-sm btn-light border"><i class="bi bi-eye me-1"></i> View Assets</a>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
