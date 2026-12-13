@extends('layouts.admin')

@section('content')
<x-page-header
    title="Pipeline Board"
    subtitle="Your leads grouped by stage. Open a lead to move it to the next stage."
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Leads' => '/admin/leads/lead-list', 'Pipeline' => '#']"
>
    <x-slot:actions>
        <a href="{{ route('admin.leads.lead-list') }}" class="btn btn-outline-navy btn-sm"><i class="bi bi-list-ul me-1"></i> List View</a>
    </x-slot:actions>
</x-page-header>

<div class="row g-3 overflow-auto flex-nowrap pb-3" style="min-height: 500px;">
    @foreach($columns as $column)
        <div class="col-12 col-md-4 col-lg-3" style="min-width: 280px;">
            <div class="card card-custom h-100 bg-light p-3 border-top border-4" style="border-top-color: {{ $column->status->color ?: '#082B54' }} !important;">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h6 class="fw-bold text-navy mb-0">{{ $column->status->name }}</h6>
                    <span class="badge bg-secondary rounded-pill">{{ $column->leads->count() }}</span>
                </div>
                <div class="d-flex flex-column gap-2">
                    @forelse($column->leads as $lead)
                        <a href="{{ route('admin.leads.lead-details', $lead->id) }}" class="card card-custom p-3 shadow-sm bg-white text-decoration-none">
                            <span class="fw-semibold text-navy small">{{ trim($lead->first_name.' '.$lead->last_name) }}</span>
                            <span class="text-muted small">{{ $lead->mobile ?: ($lead->email ?: 'No contact detail') }}</span>
                            <span class="text-muted small mt-2">{{ $lead->assigned_to_name ?: 'Unassigned' }} · {{ ucfirst(strtolower($lead->priority)) }} priority</span>
                        </a>
                    @empty
                        <p class="text-muted small mb-0">No leads in this stage.</p>
                    @endforelse
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection
