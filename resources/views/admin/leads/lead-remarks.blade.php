@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Internal Team Remarks & Notes" 
    subtitle="Add notes, customer feedback comments, and internal updates for this lead"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Leads' => '/admin/leads/lead-list', 'Remarks' => '#']"
>
    <x-slot:actions>
        <a href="/admin/leads/lead-list" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Back to Directory</a>
    </x-slot:actions>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3 mb-4">
    <div class="card-body p-4">
        <form action="#" method="POST">
            @csrf
            <label class="form-label fw-semibold">Add Internal Remark / Note</label>
            <textarea class="form-control mb-3" rows="3" placeholder="Type internal notes regarding phone conversation, requirements, or client feedback..." required></textarea>
            <div class="d-flex justify-content-between align-items-center">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" id="flagImportant">
                    <label class="form-check-label text-muted" for="flagImportant">Flag as Important Note</label>
                </div>
                <button type="submit" class="btn btn-navy btn-sm"><i class="bi bi-chat-left-text me-1"></i> Post Remark</button>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-journal-text me-2"></i>Previous Remarks History</h6>
    </div>
    <div class="card-body">
        <div class="list-group list-group-flush">
            <div class="list-group-item px-0 py-3">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="fw-semibold text-navy"><i class="bi bi-person-circle me-1"></i> Amit Sharma (Sales Executive)</span>
                    <small class="text-muted">Today, 2:45 PM</small>
                </div>
                <p class="mb-0 text-secondary">Client requested a follow-up call tomorrow at 11 AM to discuss custom plan options for 5 branch locations.</p>
            </div>
            <div class="list-group-item px-0 py-3">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="fw-semibold text-navy"><i class="bi bi-person-circle me-1"></i> Priya Patel (Branch Manager)</span>
                    <small class="text-muted">Yesterday, 5:12 PM</small>
                </div>
                <p class="mb-0 text-secondary">Initial demo completed over Google Meet. Prospect expressed strong interest in WhatsApp automation feature.</p>
            </div>
        </div>
    </div>
</div>
@endsection
