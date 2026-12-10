@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Notification Preferences" 
    subtitle="Configure channels for business alerts, WhatsApp events, security logs, and AI lead insights"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Notifications' => '#']"
/>

<div class="card card-custom p-4 max-w-2xl">
    <form action="/admin/authentication/notification-preferences" method="POST">
        @csrf
        <h5 class="fw-bold text-navy mb-3"><i class="bi bi-bell-fill me-2 text-teal"></i> Channel Subscriptions</h5>
        
        <div class="form-check form-switch py-2 border-bottom">
            <input class="form-check-input" type="checkbox" name="email_notifications" id="emailNotif" {{ ($preferences->email_enabled ?? '1') == '1' ? 'checked' : '' }}>
            <label class="form-check-label fw-semibold text-navy" for="emailNotif">
                Email Daily Digest & Reports
                <span class="d-block text-muted fw-normal small">Receive daily summaries for lead activities and credit usages.</span>
            </label>
        </div>

        <div class="form-check form-switch py-2 border-bottom">
            <input class="form-check-input" type="checkbox" name="whatsapp_notifications" id="waNotif" {{ ($preferences->whatsapp_enabled ?? '1') == '1' ? 'checked' : '' }}>
            <label class="form-check-label fw-semibold text-navy" for="waNotif">
                WhatsApp Event Alerts
                <span class="d-block text-muted fw-normal small">Instant alert when human takeover is requested or template errors occur.</span>
            </label>
        </div>

        <div class="form-check form-switch py-2 mb-4">
            <input class="form-check-input" type="checkbox" name="security_alerts" id="secNotif" {{ ($preferences->in_app_enabled ?? '1') == '1' ? 'checked' : '' }}>
            <label class="form-check-label fw-semibold text-navy" for="secNotif">
                Critical Security & Privilege Alerts
                <span class="d-block text-muted fw-normal small">Immediate notifications for new device logins or permission modifications.</span>
            </label>
        </div>

        <button type="submit" class="btn btn-navy"><i class="bi bi-save me-1"></i> Save Preferences</button>
    </form>
</div>
@endsection
