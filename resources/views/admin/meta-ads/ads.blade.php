@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Meta Ads Directory" 
    subtitle="Individual active ad creatives, headline copy, Call-to-Action buttons, and Instant Lead Forms"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Meta Ads' => '/admin/meta-ads/campaign-list', 'Ads' => '#']"
>
    <x-slot:actions>
        <a href="/admin/meta-ads/create-edit-ad" class="btn btn-navy btn-sm"><i class="bi bi-plus-lg me-1"></i> Create Campaign</a>
    </x-slot:actions>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-file-earmark-image me-2"></i>Meta Ads</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Ad Name</th>
                        <th>Call To Action</th>
                        <th>Campaign</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($ads as $ad)
                    <tr>
                        <td><div class="fw-semibold text-navy">{{ $ad->name }}</div>@if($ad->headline)<small class="text-muted">{{ $ad->headline }}</small>@endif</td>
                        <td>{{ $ad->call_to_action ? Str::headline(Str::lower($ad->call_to_action)) : 'Not set' }}</td>
                        <td>{{ $ad->campaign_name ?? 'Not set' }}</td>
                        <td><x-status-badge :status="$ad->status ?? 'draft'" /></td>
                    </tr>
                    @empty
                    <tr><td colspan="4" class="text-center text-muted py-4">No ads yet. Create a campaign to add one.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
