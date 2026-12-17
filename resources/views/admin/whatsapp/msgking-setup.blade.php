@extends('layouts.admin')

{{-- Shown while WhatsApp Broadcast is not set up for this business yet (no service key or no WhatsApp account assigned). --}}
@section('content')
<x-page-header title="WhatsApp Broadcast" subtitle="Send one message to many customers on WhatsApp" :breadcrumbs="['Dashboard'=>route('admin.dashboard.owner-dashboard'),'WhatsApp Broadcast'=>'#']" />
<div class="card border-0 shadow-sm rounded-4">
    <div class="card-body text-center py-5 px-4">
        <div class="mx-auto mb-3 rounded-4 d-grid" style="width:72px;height:72px;place-items:center;background:#ecfdf5;color:#059669;font-size:2rem"><i class="bi bi-hourglass-split"></i></div>
        <h2 class="h4 fw-bold text-navy">WhatsApp Broadcast is being set up for your account</h2>
        <p class="text-muted mx-auto mb-4" style="max-width:560px">We'll let you know when it's ready. Until then you can chat with your customers one by one in WhatsApp Chats.</p>
        <div class="d-flex flex-wrap justify-content-center gap-2">
            <a href="{{ url('/admin/whatsapp/whatsapp-inbox') }}" class="btn btn-primary"><i class="bi bi-whatsapp me-1"></i> Open WhatsApp Chats</a>
            <a href="{{ route('admin.integrations-system.create-support-ticket') }}" class="btn btn-outline-secondary"><i class="bi bi-headset me-1"></i> Contact support</a>
        </div>
    </div>
</div>
@endsection
