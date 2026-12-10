@extends('layouts.admin')

@section('content')
<x-page-header 
    title="WhatsApp Automation & Auto-Responders" 
    subtitle="Configure keyword-based automatic replies, out-of-office auto-responders, and greeting triggers"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'WhatsApp' => '/admin/whatsapp/whatsapp-inbox', 'Automation Rules' => '#']"
>
    <x-slot:actions>
        <button class="btn btn-emerald btn-sm" data-bs-toggle="modal" data-bs-target="#newAutoRuleModal"><i class="bi bi-plus-lg me-1"></i> Add Automation Rule</button>
    </x-slot:actions>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-robot me-2"></i>Active Auto-Responder Workflows</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Rule Name</th>
                        <th>Keyword Match Condition</th>
                        <th>Auto Reply Action</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <div class="fw-semibold text-navy">Welcome Greeting for New Inbound</div>
                        </td>
                        <td><span class="badge bg-light text-dark">First Message from New Lead</span></td>
                        <td>Send <code>welcome_greeting_v1</code> Template</td>
                        <td><span class="badge bg-success-subtle text-success border border-success-subtle">Active</span></td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-light border"><i class="bi bi-pencil"></i></button>
                            <button class="btn btn-sm btn-light border text-danger"><i class="bi bi-trash"></i></button>
                        </td>
                    </tr>
                    <tr>
                        <td>
                            <div class="fw-semibold text-navy">Pricing & Brochure Keyword Auto-Reply</div>
                        </td>
                        <td><span class="badge bg-light text-dark">Contains "PRICE", "PRICING", "COST"</span></td>
                        <td>Send Catalog PDF Brochure Attachment</td>
                        <td><span class="badge bg-success-subtle text-success border border-success-subtle">Active</span></td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-light border"><i class="bi bi-pencil"></i></button>
                            <button class="btn btn-sm btn-light border text-danger"><i class="bi bi-trash"></i></button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
