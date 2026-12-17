@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Business Switcher" 
    subtitle="Switch active operational business context or register a new business organization"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Business Setup' => '#', 'Switcher' => '#']"
/>

<div class="row g-4">
    @foreach($businesses as $b)
        <div class="col-md-6 col-lg-4">
            <div class="card card-custom p-4 h-100 {{ session('active_business_id') == $b->id ? 'border-emerald border-2' : '' }}">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <div class="bg-navy text-white rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 44px; height: 44px;">
                        {{ strtoupper(substr($b->name, 0, 1)) }}
                    </div>
                    @if(session('active_business_id') == $b->id)
                        <span class="badge bg-emerald text-white"><i class="bi bi-check-circle me-1"></i> Active</span>
                    @endif
                </div>
                <h5 class="fw-bold text-navy mb-1">{{ $b->name }}</h5>
                <p class="text-muted small mb-3">Role: <span class="text-capitalize fw-medium">{{ $b->role }}</span></p>

                <form action="/admin/business-setup/business-switcher/{{ $b->id }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-navy w-100 btn-sm" {{ session('active_business_id') == $b->id ? 'disabled' : '' }}>
                        Open this business
                    </button>
                </form>
            </div>
        </div>
    @endforeach
    @if($webIsBusinessOwner ?? false)
        <div class="col-md-6 col-lg-4">
            <a href="{{ route('admin.business-setup.create-business') }}" class="card card-custom p-4 h-100 text-decoration-none d-flex align-items-center justify-content-center text-center" style="border-style:dashed;min-height:180px">
                <i class="bi bi-plus-circle fs-2 text-navy" aria-hidden="true"></i>
                <b class="text-navy mt-2">Register another business</b>
                <span class="small text-muted">It gets its own leads, team, training and credits.</span>
            </a>
        </div>
    @endif
</div>
@endsection
