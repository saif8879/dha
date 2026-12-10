@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Template Meta Approval Tracker" 
    subtitle="Track Meta Cloud API review progress, approval history, and rejection feedback notes"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'WhatsApp' => '/admin/whatsapp/whatsapp-inbox', 'Approval Tracker' => '#']"
>
    <x-slot:actions>
        <button class="btn btn-outline-navy btn-sm"><i class="bi bi-arrow-repeat me-1"></i> Re-Check Meta Status</button>
    </x-slot:actions>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-clipboard-check me-2"></i>Meta Template Submission Logs</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Template Name</th>
                        <th>Category</th>
                        <th>Submitted At</th>
                        <th>Status</th>
                        <th>Meta Feedback / Reason</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><span class="fw-semibold text-navy">welcome_greeting_v1</span></td>
                        <td><span class="badge bg-light text-dark">UTILITY</span></td>
                        <td>26 Aug 2026, 11:30 AM</td>
                        <td><span class="badge bg-success">APPROVED</span></td>
                        <td><span class="text-success small">Approved automatically by Meta AI review engine</span></td>
                        <td class="text-end"><button class="btn btn-sm btn-light border"><i class="bi bi-send me-1"></i> Test Send</button></td>
                    </tr>
                    <tr>
                        <td><span class="fw-semibold text-navy">festive_offer_broadcast</span></td>
                        <td><span class="badge bg-light text-dark">MARKETING</span></td>
                        <td>Today, 09:15 AM</td>
                        <td><span class="badge bg-warning text-dark">PENDING</span></td>
                        <td><span class="text-muted small">Meta manual review in progress (Est 1-2 hours)</span></td>
                        <td class="text-end"><button class="btn btn-sm btn-light border"><i class="bi bi-arrow-repeat me-1"></i> Check</button></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
