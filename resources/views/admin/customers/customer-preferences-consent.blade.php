@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Customer Preferences & Consent Settings" 
    subtitle="Manage communication opt-ins, WhatsApp template consent status, and privacy preferences for {{ $customer->first_name ?? 'Customer' }} {{ $customer->last_name ?? '' }}"
    :breadcrumbs="[
        'Dashboard' => '/admin/dashboard/owner-dashboard', 
        'Customers' => '/admin/customers/customer-list', 
        ($customer->first_name ?? 'Profile') => '/admin/customers/customer-details/' . ($id ?? 1),
        'Consent' => '#'
    ]"
>
    <x-slot:actions>
        <a href="/admin/customers/customer-details/{{ $id ?? 1 }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Back to Profile</a>
    </x-slot:actions>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4">
        <form action="{{ route('admin.customers.customer-preferences-consent.update', $id ?? 1) }}" method="POST">
            @csrf
            
            <div class="d-flex align-items-center justify-content-between pb-3 mb-4 border-bottom">
                <div>
                    <h6 class="fw-bold text-navy mb-1"><i class="bi bi-shield-check me-2 text-emerald"></i>Communication Channels Consent</h6>
                    <p class="text-muted small mb-0">Compliant opt-in records for DPDP Act and WhatsApp Business Messaging policies</p>
                </div>
                <div class="badge bg-light text-navy border px-3 py-2">
                    <i class="bi bi-person-circle me-1"></i> {{ $customer->first_name ?? 'Customer' }} ({{ $customer->mobile ?? 'No Mobile' }})
                </div>
            </div>
            
            <div class="list-group mb-4 shadow-sm rounded-3">
                <!-- WhatsApp Consent -->
                <div class="list-group-item p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="pe-3">
                            <h6 class="mb-1 text-navy fw-semibold"><i class="bi bi-whatsapp text-success me-2"></i> WhatsApp Messaging Consent</h6>
                            <small class="text-muted">Allow sending promotional broadcasts, order updates, invoices, and AI automated replies via Official WhatsApp Cloud API</small>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input fs-5" type="checkbox" name="whatsapp_consent" value="1" id="consentWhatsapp" 
                                {{ ($customer->whatsapp_opt_in ?? true) && !($preferences->do_not_whatsapp ?? false) ? 'checked' : '' }}>
                        </div>
                    </div>
                </div>
                
                <!-- Email Consent -->
                <div class="list-group-item p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="pe-3">
                            <h6 class="mb-1 text-navy fw-semibold"><i class="bi bi-envelope text-primary me-2"></i> Email Newsletter & Marketing</h6>
                            <small class="text-muted">Opted in for business announcements, product updates, monthly statements, and promotional discount emails</small>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input fs-5" type="checkbox" name="email_consent" value="1" id="consentEmail" 
                                {{ !($preferences->do_not_email ?? false) ? 'checked' : '' }}>
                        </div>
                    </div>
                </div>

                <!-- SMS Consent -->
                <div class="list-group-item p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div class="pe-3">
                            <h6 class="mb-1 text-navy fw-semibold"><i class="bi bi-chat-left-dots text-info me-2"></i> SMS Notifications</h6>
                            <small class="text-muted">Allow critical account security OTPs, transactional receipts, and urgent service alerts via direct SMS gateway</small>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input fs-5" type="checkbox" name="sms_consent" value="1" id="consentSMS" 
                                {{ !($preferences->do_not_call ?? false) ? 'checked' : '' }}>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Delivery & Contact Window Preferences -->
            <h6 class="fw-bold text-navy mb-3"><i class="bi bi-sliders me-2 text-primary"></i>Delivery & Contact Window Preferences</h6>
            
            <div class="row g-3 mb-4">
                <div class="col-md-4">
                    <label class="form-label fw-semibold small text-secondary">Preferred Primary Channel</label>
                    <select name="preferred_contact_channel" class="form-select">
                        <option value="whatsapp" {{ ($preferences->preferred_contact_channel ?? 'whatsapp') === 'whatsapp' ? 'selected' : '' }}>WhatsApp (Recommended)</option>
                        <option value="email" {{ ($preferences->preferred_contact_channel ?? '') === 'email' ? 'selected' : '' }}>Email</option>
                        <option value="sms" {{ ($preferences->preferred_contact_channel ?? '') === 'sms' ? 'selected' : '' }}>SMS</option>
                        <option value="phone" {{ ($preferences->preferred_contact_channel ?? '') === 'phone' ? 'selected' : '' }}>Phone Call</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small text-secondary">Communication Frequency</label>
                    <select name="communication_frequency" class="form-select">
                        <option value="immediate" {{ ($preferences->communication_frequency ?? '') === 'immediate' ? 'selected' : '' }}>Real-time / Immediate</option>
                        <option value="daily" {{ ($preferences->communication_frequency ?? '') === 'daily' ? 'selected' : '' }}>Daily Digest</option>
                        <option value="weekly" {{ ($preferences->communication_frequency ?? 'weekly') === 'weekly' ? 'selected' : '' }}>Weekly Updates</option>
                        <option value="monthly" {{ ($preferences->communication_frequency ?? '') === 'monthly' ? 'selected' : '' }}>Monthly Only</option>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label fw-semibold small text-secondary">Preferred Contact Hours</label>
                    <div class="input-group">
                        <input type="time" name="preferred_contact_time_start" class="form-control" 
                            value="{{ !empty($preferences->preferred_contact_time_start) ? substr($preferences->preferred_contact_time_start, 0, 5) : '09:00' }}">
                        <span class="input-group-text">to</span>
                        <input type="time" name="preferred_contact_time_end" class="form-control" 
                            value="{{ !empty($preferences->preferred_contact_time_end) ? substr($preferences->preferred_contact_time_end, 0, 5) : '20:00' }}">
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 pt-3 border-top">
                <a href="/admin/customers/customer-details/{{ $id ?? 1 }}" class="btn btn-light border">Cancel</a>
                <button type="submit" class="btn btn-navy"><i class="bi bi-check-circle me-1"></i> Save Consent Rules</button>
            </div>
        </form>
    </div>
</div>
@endsection
