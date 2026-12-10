@extends('layouts.admin')

@section('content')
<x-page-header 
    title="WhatsApp Conversation Thread" 
    subtitle="Live 1-on-1 WhatsApp chat thread with contact details, lead pipeline stage, and quick reply actions"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Inbox' => '/admin/whatsapp/whatsapp-inbox', 'Chat Thread' => '#']"
>
    <x-slot:actions>
        <a href="/admin/whatsapp/whatsapp-inbox" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Back to Inbox</a>
    </x-slot:actions>
</x-page-header>

<div class="row g-4">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <div class="d-flex align-items-center gap-2">
                    <div class="avatar bg-success text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                        <i class="bi bi-whatsapp"></i>
                    </div>
                    <div>
                        <h6 class="mb-0 fw-bold text-navy">Rahul Sharma (+91 9876543210)</h6>
                        <small class="text-success"><i class="bi bi-circle-fill" style="font-size: 8px;"></i> 24h Customer Session Active</small>
                    </div>
                </div>
                <div class="d-flex gap-2">
                    <button class="btn btn-outline-navy btn-sm"><i class="bi bi-person-fill-gear me-1"></i> Assign Agent</button>
                    <button class="btn btn-warning btn-sm text-dark"><i class="bi bi-pause-circle me-1"></i> Pause AI Bot</button>
                </div>
            </div>
            
            <div class="card-body bg-light p-4" style="min-height: 380px; max-height: 450px; overflow-y: auto;">
                <div class="d-flex flex-column gap-3">
                    <div class="align-self-start bg-white p-3 rounded-3 shadow-sm" style="max-width: 75%;">
                        <p class="mb-1 text-dark">Hello! I saw your website and I am interested in the Business Automation plan. What are the pricing details?</p>
                        <small class="text-muted d-block text-end" style="font-size: 11px;">10:30 AM <i class="bi bi-check2-all text-primary"></i></small>
                    </div>

                    <div class="align-self-end bg-success text-white p-3 rounded-3 shadow-sm" style="max-width: 75%;">
                        <p class="mb-1">Hi Rahul! Thank you for reaching out to Dhanode AI. Our Business Automation plan starts at ₹15,000/year. Would you like a quick 10-minute live demo?</p>
                        <small class="text-white-50 d-block text-end" style="font-size: 11px;">10:32 AM <i class="bi bi-check2-all text-white"></i></small>
                    </div>
                    
                    <div class="align-self-start bg-white p-3 rounded-3 shadow-sm" style="max-width: 75%;">
                        <p class="mb-1 text-dark">Yes please, can we schedule a demo today at 3 PM?</p>
                        <small class="text-muted d-block text-end" style="font-size: 11px;">10:35 AM <i class="bi bi-check2-all text-primary"></i></small>
                    </div>
                </div>
            </div>

            <div class="card-footer bg-white p-3 border-top">
                <form action="#" method="POST">
                    @csrf
                    <div class="input-group">
                        <input type="text" class="form-control" placeholder="Type WhatsApp reply message..." required>
                        <button class="btn btn-emerald" type="submit"><i class="bi bi-send-fill me-1"></i> Send</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-3 mb-3">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-person-lines-fill me-2"></i>Contact Lead Summary</h6>
            </div>
            <div class="card-body">
                <div class="mb-2"><small class="text-muted d-block">Lead Name</small><span class="fw-semibold text-navy">Rahul Sharma</span></div>
                <div class="mb-2"><small class="text-muted d-block">Mobile Number</small><span class="fw-semibold">+91 9876543210</span></div>
                <div class="mb-2"><small class="text-muted d-block">Pipeline Stage</small><span class="badge bg-warning text-dark">Contacted</span></div>
                <div><small class="text-muted d-block">Assigned Representative</small><span class="fw-semibold text-navy">Amit Sharma</span></div>
            </div>
        </div>
    </div>
</div>
@endsection
