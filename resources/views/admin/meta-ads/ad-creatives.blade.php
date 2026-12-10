@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Meta Ad Creatives Library" 
    subtitle="Media repository for Facebook & Instagram ad banners, videos, and carousel graphics"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Meta Ads' => '/admin/meta-ads/ads', 'Creatives' => '#']"
>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-images me-2"></i>Ad Media Assets</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Creative Name</th>
                        <th>Type</th>
                        <th>Resolution</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><span class="fw-semibold text-navy">Festival_Automation_Banner.png</span></td>
                        <td><span class="badge bg-light text-dark">Image</span></td>
                        <td>1080 x 1080 px</td>
                        <td><span class="badge bg-success">ACTIVE</span></td>
                        <td class="text-end"><button class="btn btn-sm btn-light border"><i class="bi bi-download"></i></button></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
