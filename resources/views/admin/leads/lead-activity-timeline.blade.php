@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Lead Activity Timeline" 
    subtitle="Full audit trail of status changes, calls logged, WhatsApp messages sent, and team internal notes"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Leads' => '/admin/leads/lead-list', 'Timeline' => '#']"
>
    <x-slot:actions>
        <a href="/admin/leads/lead-details/{{ $lead->id ?? 1 }}" class="btn btn-outline-navy btn-sm"><i class="bi bi-person me-1"></i> Lead Profile</a>
    </x-slot:actions>
</x-page-header>

<div class="row g-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body">
                <div class="text-center pb-3 border-bottom">
                    <div class="avatar bg-navy text-white rounded-circle mx-auto mb-2 d-flex align-items-center justify-content-center" style="width: 56px; height: 56px; font-size: 20px;">
                        {{ strtoupper(substr($lead->name ?? 'John Doe', 0, 1)) }}
                    </div>
                    <h5 class="fw-bold text-navy mb-1">{{ $lead->name ?? 'John Doe' }}</h5>
                    <span class="badge bg-success">Active Lead</span>
                </div>
                
                <div class="py-3">
                    <div class="mb-2"><small class="text-muted d-block">Email</small><span class="fw-semibold">{{ $lead->email ?? 'john@example.com' }}</span></div>
                    <div class="mb-2"><small class="text-muted d-block">Mobile</small><span class="fw-semibold">{{ $lead->mobile ?? '+91 9876543210' }}</span></div>
                    <div class="mb-2"><small class="text-muted d-block">Public ID</small><span class="badge bg-light text-dark">{{ $lead->public_id ?? 'LED-001' }}</span></div>
                    <div><small class="text-muted d-block">Assigned Representative</small><span class="fw-semibold text-navy">Amit Sharma</span></div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-clock-history me-2"></i>Activity & Communication History</h6>
            </div>
            <div class="card-body">
                <x-activity-timeline :activities="$activities ?? []" />
            </div>
        </div>
    </div>
</div>
@endsection
