@extends('layouts.admin')

@section('content')
<x-page-header 
    title="WhatsApp Template Directory" 
    subtitle="Manage official Meta WhatsApp message templates, category classifications, and sync approval status"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'WhatsApp' => '/admin/whatsapp/whatsapp-inbox', 'Templates' => '#']"
>
    <x-slot:actions>
        <a href="/admin/whatsapp/create-edit-template" class="btn btn-emerald btn-sm"><i class="bi bi-plus-lg me-1"></i> Create Meta Template</a>
    </x-slot:actions>
</x-page-header>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <x-kpi-card title="Approved Templates" value="14 Active" trend="Ready to Send" icon="bi-check-circle" color="success" />
    </div>
    <div class="col-md-3">
        <x-kpi-card title="Pending Meta Review" value="2 Templates" trend="In Review" icon="bi-clock" color="warning" />
    </div>
    <div class="col-md-3">
        <x-kpi-card title="Rejected Templates" value="0 Templates" trend="Clean Quality" icon="bi-x-circle" color="danger" />
    </div>
    <div class="col-md-3">
        <x-kpi-card title="Supported Languages" value="English, Hindi" trend="Multi-lang" icon="bi-translate" color="info" />
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-file-earmark-code me-2"></i>Meta Message Templates</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Template Name</th>
                        <th>Category</th>
                        <th>Language</th>
                        <th>Meta Approval Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <div class="fw-semibold text-navy">welcome_greeting_v1</div>
                            <small class="text-muted">Header image + greeting body + 2 quick reply buttons</small>
                        </td>
                        <td><span class="badge bg-light text-dark">UTILITY</span></td>
                        <td>en_US</td>
                        <td><span class="badge bg-success-subtle text-success border border-success-subtle">APPROVED</span></td>
                        <td class="text-end">
                            <a href="/admin/whatsapp/template-approval-status" class="btn btn-sm btn-light border"><i class="bi bi-eye me-1"></i> Details</a>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <div class="fw-semibold text-navy">festive_offer_broadcast</div>
                            <small class="text-muted">Promo text body + CTA website link button</small>
                        </td>
                        <td><span class="badge bg-light text-dark">MARKETING</span></td>
                        <td>en_US</td>
                        <td><span class="badge bg-warning-subtle text-warning border border-warning-subtle">PENDING</span></td>
                        <td class="text-end">
                            <a href="/admin/whatsapp/template-approval-status" class="btn btn-sm btn-light border"><i class="bi bi-eye me-1"></i> Details</a>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
