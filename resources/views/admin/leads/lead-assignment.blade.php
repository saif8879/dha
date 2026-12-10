@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Lead Assignment" 
    subtitle="Allocate unassigned leads to active team members or reassign existing deals"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Leads' => '/admin/leads/lead-list', 'Lead Assignment' => '#']"
>
    <x-slot:actions>
        <a href="/admin/leads/assignment-rules" class="btn btn-outline-navy btn-sm"><i class="bi bi-gear me-1"></i> Configure Auto-Rules</a>
    </x-slot:actions>
</x-page-header>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <x-kpi-card title="Unassigned Leads" value="14" trend="+3 today" icon="bi-person-exclamation" color="warning" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="Active Sales Reps" value="6" trend="All Available" icon="bi-people" color="success" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="Avg Assignment Time" value="12 mins" trend="-4 mins fast" icon="bi-clock-history" color="info" />
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-person-plus me-2"></i>Batch Lead Assignment</h6>
        <button class="btn btn-navy btn-sm" id="btn-batch-assign"><i class="bi bi-send me-1"></i> Assign Selected Leads</button>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 40px;"><input type="checkbox" class="form-check-input"></th>
                        <th>Lead Name</th>
                        <th>Source</th>
                        <th>Created At</th>
                        <th>Current Assigned To</th>
                        <th>Reassign To</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($leads ?? [] as $lead)
                    <tr>
                        <td><input type="checkbox" class="form-check-input"></td>
                        <td>
                            <div class="fw-semibold text-navy">{{ $lead->name }}</div>
                            <small class="text-muted">{{ $lead->email ?? $lead->mobile }}</small>
                        </td>
                        <td><span class="badge bg-light text-dark">Website Form</span></td>
                        <td>{{ \Carbon\Carbon::parse($lead->created_at ?? now())->diffForHumans() }}</td>
                        <td><span class="badge bg-warning text-dark">Unassigned</span></td>
                        <td>
                            <select class="form-select form-select-sm" style="max-width: 200px;">
                                <option value="">Select Rep...</option>
                                <option value="1">Amit Sharma (Sales Rep)</option>
                                <option value="2">Priya Patel (Senior Executive)</option>
                                <option value="3">Rahul Verma (Branch Lead)</option>
                            </select>
                        </td>
                        <td><button class="btn btn-navy btn-sm py-1 px-3">Assign</button></td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-4 text-muted">All leads are currently assigned to team members.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
