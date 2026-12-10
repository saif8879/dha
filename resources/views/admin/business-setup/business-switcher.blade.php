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
                        Switch Context
                    </button>
                </form>
            </div>
        </div>
    @endforeach
</div>
@endsection
