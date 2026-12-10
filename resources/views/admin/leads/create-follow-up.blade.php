@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Schedule New Follow-up" 
    subtitle="Set a phone call, meeting, or demo task reminder for a specific lead"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Leads' => '/admin/leads/lead-list', 'Schedule' => '#']"
>
    <x-slot:actions>
        <a href="/admin/leads/follow-up-calendar" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Back to Calendar</a>
    </x-slot:actions>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4">
        <form action="#" method="POST">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Select Lead <span class="text-danger">*</span></label>
                    <select name="lead_id" class="form-select" required>
                        <option value="">Choose Lead...</option>
                        <option value="1">Rahul Sharma (+91 9876543210)</option>
                        <option value="2">Sanjay Verma (sanjay@example.com)</option>
                        <option value="3">Neha Kapoor (Meta Ad Lead)</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Follow-up Type</label>
                    <select name="type" class="form-select">
                        <option value="call">Phone Call</option>
                        <option value="meeting">In-Person Meeting</option>
                        <option value="demo">Product Demo</option>
                        <option value="whatsapp">WhatsApp Message</option>
                        <option value="email">Email Follow-up</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Scheduled Date & Time <span class="text-danger">*</span></label>
                    <input type="datetime-local" name="scheduled_at" class="form-control" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Assign To</label>
                    <select name="assigned_to" class="form-select">
                        <option value="1">Amit Sharma (Me)</option>
                        <option value="2">Priya Patel</option>
                        <option value="3">Rahul Verma</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Agenda / Notes</label>
                    <textarea name="notes" class="form-control" rows="3" placeholder="Specify meeting agenda or topic to discuss..."></textarea>
                </div>
            </div>
            
            <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                <a href="/admin/leads/follow-up-calendar" class="btn btn-light">Cancel</a>
                <button type="submit" class="btn btn-navy"><i class="bi bi-calendar-check me-1"></i> Save Follow-up Task</button>
            </div>
        </form>
    </div>
</div>
@endsection
