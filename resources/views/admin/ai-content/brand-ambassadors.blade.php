@extends('layouts.admin')
@section('content')
<x-page-header title="Brand Ambassador Marketplace" subtitle="Preview premium digital talent and manage ambassadors licensed to {{ $business->name }}" :breadcrumbs="['Dashboard'=>route('admin.dashboard.owner-dashboard'),'AI'=>'#','Brand Ambassadors'=>'#']" />
@if(session('success'))<div class="alert alert-success shadow-sm">{{ session('success') }}</div>@endif
<div class="d-flex flex-wrap gap-3 justify-content-between align-items-center mb-4">
    <div class="btn-group shadow-sm" role="group">
        <a href="{{ route('admin.ai-content.brand-ambassadors') }}" class="btn {{ $tab === 'available' ? 'btn-primary' : 'btn-light' }}">Marketplace <span class="badge bg-white text-primary ms-1">{{ count($inventory['available']) }}</span></a>
        <a href="{{ route('admin.ai-content.brand-ambassadors', ['tab'=>'owned']) }}" class="btn {{ $tab === 'owned' ? 'btn-primary' : 'btn-light' }}">Owned <span class="badge bg-white text-primary ms-1">{{ count($inventory['owned']) }}</span></a>
    </div>
    <div class="input-group shadow-sm" style="max-width:380px"><span class="input-group-text bg-white border-end-0"><i class="bi bi-search"></i></span><input id="ambassadorSearch" class="form-control border-start-0" placeholder="Search name, industry or tagline"></div>
</div>
@php($rows = $inventory[$tab])
<div class="row g-4" id="ambassadorGrid">
@forelse($rows as $item)
<div class="col-sm-6 col-xl-4 ambassador-item" data-search="{{ Str::lower($item['name'].' '.$item['industry'].' '.$item['tagline']) }}">
    <a href="{{ route('admin.ai-content.brand-ambassadors.show', $item['id']) }}" class="card border-0 shadow-sm h-100 overflow-hidden text-decoration-none ambassador-market-card">
        <div class="position-relative bg-dark overflow-hidden" style="min-height:430px">
            <img src="{{ $item['image_url'] }}" alt="{{ $item['name'] }}" class="w-100 h-100 position-absolute object-fit-cover" loading="lazy">
            <div class="position-absolute top-0 start-0 end-0 p-3 d-flex justify-content-between">
                <span class="badge {{ $item['owned'] ? 'bg-success' : ($item['is_exclusive'] ? 'bg-warning text-dark' : 'bg-primary') }}">{{ $item['owned'] ? 'OWNED' : ($item['is_exclusive'] ? 'EXCLUSIVE' : 'AVAILABLE') }}</span>
                @if($item['video_url'])<span class="badge bg-dark bg-opacity-75"><i class="bi bi-play-circle me-1"></i>Video</span>@endif
            </div>
            <div class="position-absolute bottom-0 start-0 end-0 p-4 text-white" style="background:linear-gradient(transparent,rgba(4,18,45,.95))">
                <div class="small text-uppercase opacity-75">{{ $item['industry'] ?: 'Digital ambassador' }}</div><h3 class="mb-1">{{ $item['name'] }}</h3><p class="mb-3 opacity-75">{{ $item['tagline'] }}</p>
                <div class="d-flex justify-content-between align-items-center"><strong>{{ number_format($item['monthly_credits']) }} credits/month</strong><span class="btn btn-light btn-sm">View profile</span></div>
            </div>
        </div>
    </a>
</div>
@empty
<div class="col-12"><div class="card border-0 shadow-sm p-5 text-center"><i class="bi bi-person-bounding-box fs-1 text-primary"></i><h4 class="mt-3">{{ $tab === 'owned' ? 'No owned ambassadors yet' : 'No ambassadors currently available' }}</h4><p class="text-muted mb-0">{{ $tab === 'owned' ? 'Preview the marketplace and license an ambassador first.' : 'New talent will appear here when published.' }}</p></div></div>
@endforelse
</div>
<style>.ambassador-market-card{transition:transform .2s ease,box-shadow .2s ease}.ambassador-market-card:hover{transform:translateY(-6px);box-shadow:0 1rem 2.5rem rgba(13,57,120,.18)!important}.object-fit-cover{object-fit:cover}</style>
<script>document.getElementById('ambassadorSearch').addEventListener('input',function(){const q=this.value.trim().toLowerCase();document.querySelectorAll('.ambassador-item').forEach(el=>el.classList.toggle('d-none',!el.dataset.search.includes(q)));});</script>
@endsection