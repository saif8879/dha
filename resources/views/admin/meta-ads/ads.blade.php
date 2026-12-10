@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Meta Ads Directory" 
    subtitle="Individual active ad creatives, headline copy, Call-to-Action buttons, and Instant Lead Forms"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Meta Ads' => '/admin/meta-ads/campaign-list', 'Ads' => '#']"
>
    <x-slot:actions>
        <a href="/admin/meta-ads/create-edit-ad" class="btn btn-navy btn-sm"><i class="bi bi-plus-lg me-1"></i> Create New Ad</a>
    </x-slot:actions>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-file-earmark-image me-2"></i>Active Meta Ads</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Ad Name</th>
                        <th>Call To Action</th>
                        <th>Instant Form</th>
                        <th>Impressions</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <div class="fw-semibold text-navy">Festive Automation Discount Video Ad</div>
                            <small class="text-muted">Primary Copy: "Automate your WhatsApp leads..."</small>
                        </td>
                        <td><span class="badge bg-light text-dark">GET_QUOTE</span></td>
                        <td><span class="badge bg-primary">Lead_Form_v1 (Mapped)</span></td>
                        <td>48,500</td>
                        <td><span class="badge bg-success-subtle text-success border border-success-subtle">ACTIVE</span></td>
                        <td class="text-end">
                            <a href="/admin/meta-ads/lead-forms-mapping" class="btn btn-sm btn-light border"><i class="bi bi-diagram-2 me-1"></i> Form Mappings</a>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
