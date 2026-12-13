@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Meta Ad Sets Directory" 
    subtitle="Configure audience targeting, age/gender demographics, locations, and ad placements"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Meta Ads' => '/admin/meta-ads/campaign-list', 'Ad Sets' => '#']"
>
    <x-slot:actions>
        <a href="/admin/meta-ads/create-edit-ad-set" class="btn btn-navy btn-sm"><i class="bi bi-plus-lg me-1"></i> Create Campaign</a>
    </x-slot:actions>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-layers me-2"></i>Ad Sets</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Ad Set Name</th>
                        <th>Target Location</th>
                        <th>Age Range</th>
                        <th>Campaign</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($adSets as $set)
                    @php($target = json_decode($set->targeting ?? '{}', true) ?: [])
                    <tr>
                        <td><div class="fw-semibold text-navy">{{ $set->name }}</div>@if(!empty($target['interests']))<small class="text-muted">Interests: {{ implode(', ', (array) $target['interests']) }}</small>@endif</td>
                        <td>{{ implode(', ', (array) ($target['locations'] ?? [])) ?: 'Not set' }}</td>
                        <td>{{ $target['age_min'] ?? 18 }} - {{ $target['age_max'] ?? 65 }} years</td>
                        <td>{{ $set->campaign_name }}</td>
                        <td><x-status-badge :status="$set->status ?? 'draft'" /></td>
                        <td class="text-end"><a href="{{ route('admin.meta-ads.wizard.ad-set', $set->campaign_public_id) }}" class="btn btn-sm btn-light border">Open</a></td>
                    </tr>
                    @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">No ad sets yet. Create a campaign to add one.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
