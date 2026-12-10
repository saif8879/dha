@extends('layouts.admin')

@section('content')
<x-page-header 
    title="WhatsApp Media & Attachments Library" 
    subtitle="Manage uploaded PDF brochures, images, videos, and document attachments for WhatsApp broadcasts"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'WhatsApp' => '/admin/whatsapp/whatsapp-inbox', 'Media Library' => '#']"
>
    <x-slot:actions>
        <button class="btn btn-navy btn-sm" data-bs-toggle="modal" data-bs-target="#uploadMediaModal"><i class="bi bi-upload me-1"></i> Upload New Media Asset</button>
    </x-slot:actions>
</x-page-header>

<div class="row g-4 mb-4">
    <div class="col-md-3">
        <x-kpi-card title="PDF Documents" value="12 Files" trend="Brochures & Proposals" icon="bi-file-earmark-pdf" color="danger" />
    </div>
    <div class="col-md-3">
        <x-kpi-card title="Images & Banners" value="34 Uploads" trend="JPEG / PNG" icon="bi-image" color="primary" />
    </div>
    <div class="col-md-3">
        <x-kpi-card title="Product Videos" value="6 MP4s" trend="Demo Clips" icon="bi-camera-video" color="success" />
    </div>
    <div class="col-md-3">
        <x-kpi-card title="Media Storage Used" value="142 MB" trend="Unlimited Tier" icon="bi-hdd-network" color="info" />
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-folder2-open me-2"></i>Media Asset Repository</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Asset Name</th>
                        <th>Type</th>
                        <th>File Size</th>
                        <th>Uploaded Date</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <div class="fw-semibold text-navy"><i class="bi bi-file-earmark-pdf text-danger me-2"></i> Business_Services_Catalog_2026.pdf</div>
                        </td>
                        <td><span class="badge bg-light text-dark">PDF Document</span></td>
                        <td>2.4 MB</td>
                        <td>12 Jan 2026</td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-light border"><i class="bi bi-link-45deg"></i> Copy Link</button>
                            <button class="btn btn-sm btn-light border text-danger"><i class="bi bi-trash"></i></button>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <div class="fw-semibold text-navy"><i class="bi bi-image text-primary me-2"></i> Festive_Discount_Banner.png</div>
                        </td>
                        <td><span class="badge bg-light text-dark">PNG Image</span></td>
                        <td>650 KB</td>
                        <td>18 Jan 2026</td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-light border"><i class="bi bi-link-45deg"></i> Copy Link</button>
                            <button class="btn btn-sm btn-light border text-danger"><i class="bi bi-trash"></i></button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
