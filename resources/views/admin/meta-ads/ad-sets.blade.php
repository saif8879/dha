@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Meta Ad Sets Directory" 
    subtitle="Configure audience targeting, age/gender demographics, locations, and ad placements"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Meta Ads' => '/admin/meta-ads/campaign-list', 'Ad Sets' => '#']"
>
    <x-slot:actions>
        <a href="/admin/meta-ads/create-edit-ad-set" class="btn btn-navy btn-sm"><i class="bi bi-plus-lg me-1"></i> Create Ad Set</a>
    </x-slot:actions>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-layers me-2"></i>Active Ad Sets</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Ad Set Name</th>
                        <th>Target Location</th>
                        <th>Age Range</th>
                        <th>Placements</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <div class="fw-semibold text-navy">Business Owners & Founders (India)</div>
                            <small class="text-muted">Interests: Entrepreneurship, SaaS, Small Business</small>
                        </td>
                        <td>India (All Major Metro Cities)</td>
                        <td>25 - 55 Years</td>
                        <td><span class="badge bg-light text-dark">Feeds & Stories</span></td>
                        <td><span class="badge bg-success-subtle text-success border border-success-subtle">ACTIVE</span></td>
                        <td class="text-end">
                            <a href="/admin/meta-ads/ads" class="btn btn-sm btn-light border"><i class="bi bi-file-earmark-image me-1"></i> Ads</a>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
