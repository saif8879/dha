@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Brand Identity Kits" 
    subtitle="Configure brand logos, primary/secondary hex color palettes, font styles, and brand voice guidelines"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'AI Studio' => '/admin/ai-content/content-projects', 'Brand Kits' => '#']"
>
    <x-slot:actions>
        <a href="/admin/ai-content/create-edit-brand-kit" class="btn btn-navy btn-sm"><i class="bi bi-plus-lg me-1"></i> Create Brand Kit</a>
    </x-slot:actions>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-palette me-2"></i>Active Business Brand Identity Kits</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Kit Name</th>
                        <th>Color Palette Swatches</th>
                        <th>Font Family</th>
                        <th>Brand Voice Tone</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <div class="fw-semibold text-navy">Primary Business Brand Kit</div>
                            <small class="text-muted">Default Kit</small>
                        </td>
                        <td>
                            <div class="d-flex align-items-center gap-1">
                                <div class="rounded-circle border" style="width: 20px; height: 20px; background-color: #082B54;" title="#082B54 Navy"></div>
                                <div class="rounded-circle border" style="width: 20px; height: 20px; background-color: #08A873;" title="#08A873 Emerald"></div>
                                <div class="rounded-circle border" style="width: 20px; height: 20px; background-color: #0E8E8C;" title="#0E8E8C Teal"></div>
                            </div>
                        </td>
                        <td><span class="badge bg-light text-dark">Inter / Plus Jakarta Sans</span></td>
                        <td><span class="badge bg-primary-subtle text-primary border border-primary-subtle">Professional & Trustworthy</span></td>
                        <td class="text-end">
                            <a href="/admin/ai-content/create-edit-brand-kit" class="btn btn-sm btn-light border"><i class="bi bi-pencil"></i> Edit</a>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
