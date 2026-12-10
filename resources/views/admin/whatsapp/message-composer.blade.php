@extends('layouts.admin')

@section('content')
<x-page-header 
    title="WhatsApp Outbound Message Composer" 
    subtitle="Compose direct customer messages or select approved Meta templates for broadcast messaging"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'WhatsApp' => '/admin/whatsapp/whatsapp-inbox', 'Composer' => '#']"
>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4">
        <form action="#" method="POST">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Recipient Contact / Phone Number <span class="text-danger">*</span></label>
                    <input type="text" name="recipient" class="form-control" placeholder="+91 98765 43210 or Select Lead" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Message Type</label>
                    <select name="message_type" class="form-select">
                        <option value="session" selected>Session Message (24-Hour Active Window)</option>
                        <option value="template">Meta Approved Template (Out of Session)</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Message Text</label>
                    <textarea name="message_body" class="form-control" rows="4" placeholder="Type your WhatsApp message content here..." required></textarea>
                </div>
            </div>
            
            <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                <a href="/admin/whatsapp/whatsapp-inbox" class="btn btn-light">Cancel</a>
                <button type="submit" class="btn btn-emerald"><i class="bi bi-send me-1"></i> Send WhatsApp Message</button>
            </div>
        </form>
    </div>
</div>
@endsection
