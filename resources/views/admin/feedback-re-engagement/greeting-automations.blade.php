@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Greeting Automations & Event Triggers" 
    subtitle="Configure automated birthday wishes, anniversary greetings, and festival broadcast rules"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Feedback' => '#', 'Greetings' => '#']"
>
    <x-slot:actions>
        <button class="btn btn-navy btn-sm" data-bs-toggle="modal" data-bs-target="#newGreetingModal"><i class="bi bi-plus-lg me-1"></i> Add Greeting Rule</button>
    </x-slot:actions>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-gift me-2"></i>Active Automated Greeting Rules</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Greeting Rule Name</th>
                        <th>Event Trigger</th>
                        <th>Channel</th>
                        <th>Dispatch Time</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-semibold text-navy"><i class="bi bi-gift text-danger me-2"></i> Birthday Celebration WhatsApp Message</td>
                        <td>Customer Birthday Event</td>
                        <td><span class="badge bg-light text-dark"><i class="bi bi-whatsapp text-success me-1"></i> WhatsApp</span></td>
                        <td>09:00 AM (Day of Event)</td>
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
