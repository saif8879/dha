@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Pipeline Kanban Board" 
    subtitle="Drag-and-drop pipeline stage tracking from New Lead to Qualified and Closed Won"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Leads' => '/admin/leads/lead-list', 'Kanban' => '#']"
>
    <x-slot:actions>
        <a href="/admin/leads/lead-list" class="btn btn-outline-navy btn-sm"><i class="bi bi-list-ul me-1"></i> List View</a>
    </x-slot:actions>
</x-page-header>

<div class="row g-3 overflow-auto flex-nowrap pb-3" style="min-height: 500px;">
    @php
        $stages = [
            1 => ['title' => 'New Inbound', 'color' => 'navy'],
            2 => ['title' => 'Contacted', 'color' => 'teal'],
            3 => ['title' => 'Proposal Sent', 'color' => 'warning'],
            4 => ['title' => 'Closed Won', 'color' => 'emerald'],
        ];
    @endphp

    @foreach($stages as $stageId => $stage)
        <div class="col-12 col-md-4 col-lg-3" style="min-width: 280px;">
            <div class="card card-custom h-100 bg-light p-3 border-top border-4 border-{{ $stage['color'] }}">
                <div class="d-flex align-items-center justify-content-between mb-3">
                    <h6 class="fw-bold text-navy mb-0">{{ $stage['title'] }}</h6>
                    <span class="badge bg-secondary rounded-pill">0</span>
                </div>

                <div class="d-flex flex-column gap-2">
                    <div class="card card-custom p-3 shadow-sm bg-white">
                        <span class="fw-semibold text-navy small">Demo Sample Lead</span>
                        <span class="text-muted fs-7">sample@company.com</span>
                        <div class="mt-2 d-flex align-items-center justify-content-between">
                            <span class="badge bg-light text-dark fs-7">High Priority</span>
                            <a href="/admin/leads/lead-details/1" class="text-decoration-none small">View <i class="bi bi-arrow-right"></i></a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>
@endsection
