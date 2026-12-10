@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Branch Switcher" 
    subtitle="Switch active operating branch location context to manage localized team and pipeline"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Branches' => '/admin/branches/branch-list', 'Branch Switcher' => '#']"
/>

<div class="row g-4">
    @forelse($branches as $b)
        <div class="col-md-6 col-lg-4">
            <div class="card card-custom border-0 shadow-sm rounded-3 p-4 h-100 {{ session('active_branch_id', 1) == $b->id ? 'border-2 border-emerald' : '' }}">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div class="bg-navy text-white rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 44px; height: 44px;">
                        <i class="bi bi-geo-alt-fill text-emerald"></i>
                    </div>
                    @if(session('active_branch_id', 1) == $b->id)
                        <span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-check-circle me-1"></i> Active Branch</span>
                    @endif
                </div>
                <h5 class="fw-bold text-navy mb-1">{{ $b->name }}</h5>
                <p class="text-muted small mb-3">Code: <span class="badge bg-light text-dark font-monospace">{{ $b->code }}</span></p>

                <form action="/admin/branches/branch-switcher/{{ $b->id }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-navy w-100 btn-sm" {{ session('active_branch_id', 1) == $b->id ? 'disabled' : '' }}>
                        Switch to this Branch
                    </button>
                </form>
            </div>
        </div>
    @empty
        <div class="col-12 text-center py-5">
            <i class="bi bi-diagram-3 fs-1 text-muted d-block mb-3"></i>
            <h6 class="text-muted">No branches found.</h6>
            <a href="/admin/branches/create-branch" class="btn btn-navy btn-sm mt-2"><i class="bi bi-plus-lg me-1"></i> Create First Branch</a>
        </div>
    @endforelse
</div>
@endsection
