@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Create Meta WhatsApp Template" 
    subtitle="Design interactive message templates with live WhatsApp mobile preview and submit for Meta approval"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'WhatsApp' => '/admin/whatsapp/whatsapp-inbox', 'Create Template' => '#']"
>
    <x-slot:actions>
        <a href="/admin/whatsapp/template-list" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Back to Templates</a>
    </x-slot:actions>
</x-page-header>

<div class="row g-4">
    <div class="col-md-7">
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body p-4">
                <form action="#" method="POST">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Template Name (Lowercase & Underscores) <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control" placeholder="e.g. welcome_offer_v1" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Category <span class="text-danger">*</span></label>
                            <select name="category" class="form-select" required>
                                <option value="UTILITY" selected>UTILITY (Order updates, confirmations)</option>
                                <option value="MARKETING">MARKETING (Promotions, offers, announcements)</option>
                                <option value="AUTHENTICATION">AUTHENTICATION (OTP codes)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Language</label>
                            <select name="language" class="form-select">
                                <option value="en_US" selected>English (US)</option>
                                <option value="hi">Hindi (hi)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-semibold">Header Type</label>
                            <select name="header_type" class="form-select">
                                <option value="NONE">None</option>
                                <option value="TEXT">Text Header</option>
                                <option value="IMAGE">Image Header</option>
                                <option value="DOCUMENT">PDF Document</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Body Text <span class="text-danger">*</span></label>
                            <textarea name="body" class="form-control" rows="4" placeholder="Hello {{1}}, thank you for reaching out to Dhanode AI. Your account ID is {{2}}." required></textarea>
                            <small class="text-muted">Use <code>@{{1}}</code>, <code>@{{2}}</code> for dynamic variables.</small>
                        </div>
                        <div class="col-12">
                            <label class="form-label fw-semibold">Footer Text (Optional)</label>
                            <input type="text" name="footer" class="form-control" placeholder="e.g. Reply STOP to unsubscribe">
                        </div>
                    </div>
                    
                    <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                        <a href="/admin/whatsapp/template-list" class="btn btn-light">Cancel</a>
                        <button type="submit" class="btn btn-emerald"><i class="bi bi-send-check me-1"></i> Submit to Meta for Review</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-5">
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-phone me-2"></i>Live WhatsApp Mobile Preview</h6>
            </div>
            <div class="card-body p-4 bg-light text-center">
                <div class="border rounded-4 bg-white p-3 shadow-sm text-start mx-auto" style="max-width: 320px; font-family: sans-serif;">
                    <div class="d-flex align-items-center gap-2 border-bottom pb-2 mb-2">
                        <div class="bg-success text-white rounded-circle p-1" style="width: 28px; height: 28px; font-size: 14px; text-align: center;"><i class="bi bi-whatsapp"></i></div>
                        <span class="fw-bold text-dark small">Dhanode AI Official</span>
                    </div>
                    <div class="p-2 bg-success-subtle rounded-3 text-dark small mb-2">
                        <strong>Hello [Customer Name]</strong>,<br>
                        Thank you for reaching out to Dhanode AI. Your appointment is confirmed for tomorrow.
                    </div>
                    <div class="text-muted text-center small border-top pt-2">
                        <small class="text-primary fw-semibold cursor-pointer">Quick Reply: Confirm Appointment</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
