@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Human Takeover & Agent Handoff" 
    subtitle="Manage automated bot-to-human agent handoff rules and chat assignment timeouts"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'WhatsApp' => '/admin/whatsapp/whatsapp-inbox', 'Human Takeover' => '#']"
>
    <x-slot:actions>
        <button class="btn btn-navy btn-sm" data-bs-toggle="modal" data-bs-target="#newHandoffRuleModal"><i class="bi bi-plus-lg me-1"></i> Add Handoff Trigger</button>
    </x-slot:actions>
</x-page-header>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <x-kpi-card title="Chats in Human Mode" value="6 Active" trend="Bot Paused" icon="bi-person-check" color="primary" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="Chats in AI Bot Mode" value="42 Active" trend="Automated" icon="bi-robot" color="success" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="Avg Agent Response Time" value="1.8 Mins" trend="Fast Support" icon="bi-lightning-charge" color="info" />
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-arrow-left-right me-2"></i>Active Human Agent Handoff Queue</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Contact Name</th>
                        <th>Handoff Trigger Reason</th>
                        <th>Handed Over At</th>
                        <th>Assigned Human Agent</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <div class="fw-semibold text-navy">Rahul Sharma</div>
                            <small class="text-muted">+91 9876543210</small>
                        </td>
                        <td><span class="badge bg-danger-subtle text-danger border border-danger-subtle">Requested Human Agent</span></td>
                        <td>Today, 10:35 AM</td>
                        <td>Amit Sharma</td>
                        <td><span class="badge bg-warning text-dark">Agent Replying</span></td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-outline-success"><i class="bi bi-robot me-1"></i> Resume Bot</button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
