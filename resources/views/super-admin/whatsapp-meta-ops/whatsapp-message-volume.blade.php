@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Global WhatsApp Message Volume Telemetry</h4>
        <p class="text-muted small mb-0">Total outbound utility, marketing, and service messages processed by platform queue workers</p>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <x-kpi-card title="Sent Today" value="48,250 Msgs" trend="Peak: 11 AM" icon="bi-whatsapp" color="success" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="Delivered Rate" value="98.4%" trend="1.6% Failed/Bounced" icon="bi-check-all" color="primary" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="Read Rate" value="74.2%" trend="High Engagement" icon="bi-eye" color="info" />
    </div>
</div>
@endsection
