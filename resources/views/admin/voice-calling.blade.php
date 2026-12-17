@extends('layouts.admin')
@section('content')
{{-- Same check as the menu's "Soon" badge: until the calling service is set up, only a short "coming soon" page shows. --}}
@php($voiceReady = app(\App\Services\Platform\FeatureReadiness::class)->voice())
@unless($voiceReady)
<x-page-header title="AI Calling" subtitle="Call your customers with a recorded message and see who answered" />
<div class="card border-0 shadow-sm rounded-4" data-voice-coming-soon>
    <div class="card-body text-center py-5 px-4">
        <div class="mx-auto mb-3 rounded-4 d-grid" style="width:72px;height:72px;place-items:center;background:#eef2ff;color:#4f46e5;font-size:2rem"><i class="bi bi-telephone-outbound"></i></div>
        <span class="badge rounded-pill text-bg-primary mb-2">Coming soon</span>
        <h2 class="h4 fw-bold text-navy">AI Calling is coming soon</h2>
        <p class="text-muted mx-auto mb-0" style="max-width:560px">Soon you will be able to call many customers at once with a short recorded message, and see who answered and which key they pressed. We'll let you know when it is ready.</p>
    </div>
</div>
@else
<x-page-header title="AI Calling" subtitle="Audio templates, scheduled campaigns and call reports · Asia/Kolkata">
    <x-slot:actions><button type="button" class="btn btn-outline-primary" id="voiceRefresh"><i class="bi bi-arrow-clockwise"></i> Refresh</button></x-slot:actions>
</x-page-header>
<div id="voiceWorkspace" data-business="{{ $webActiveBusiness->public_id }}" data-branch="{{ $webActiveBranch?->public_id }}">
    <div id="voiceNotice" role="status" aria-live="polite"></div>
    <div id="voiceStats" class="row g-3 mb-4" aria-busy="true"><p class="text-muted">Loading voice calling workspace…</p></div>
    <ul class="nav nav-tabs mb-4" role="tablist">
        @foreach(['templates'=>'Templates','campaigns'=>'Campaigns','reports'=>'Call Reports'] as $key => $label)
            <li class="nav-item" role="presentation"><button class="nav-link {{ $loop->first ? 'active' : '' }}" id="voice-tab-{{ $key }}" data-bs-toggle="tab" data-bs-target="#voice-{{ $key }}" type="button" role="tab" aria-controls="voice-{{ $key }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $label }}</button></li>
        @endforeach
    </ul>
    <div class="tab-content">
        <section id="voice-templates" class="tab-pane fade show active" role="tabpanel" aria-labelledby="voice-tab-templates">
            <div class="card mb-3"><div class="card-body"><div class="d-flex flex-wrap align-items-center justify-content-between gap-3"><div><h2 class="h5 mb-1">Voice templates</h2><p class="text-muted mb-0">MP3 / WAV · up to 30 seconds · workspace review required</p></div><button class="btn btn-primary" data-voice-action="upload" disabled>New template</button></div></div></div>
            <div id="voiceTemplateRows"></div>
        </section>
        <section id="voice-campaigns" class="tab-pane fade" role="tabpanel" aria-labelledby="voice-tab-campaigns">
            <div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h5 mb-0">Campaigns</h2><button class="btn btn-primary" data-voice-action="create" disabled>Create campaign</button></div><div id="voiceCampaignRows"></div>
        </section>
        <section id="voice-reports" class="tab-pane fade" role="tabpanel" aria-labelledby="voice-tab-reports">
            <form id="voiceReportFilter" class="card card-body mb-3"><div class="row g-3">
                <div class="col-md-3"><label class="form-label" for="vrPhone">Phone</label><input class="form-control" id="vrPhone" name="phone" maxlength="15"></div>
                <div class="col-md-2"><label class="form-label" for="vrStatus">Status</label><select class="form-select" id="vrStatus" name="status"><option value="">All</option>@foreach(['queued','submitting','accepted','reported','unknown','failed','cancelled'] as $status)<option value="{{ $status }}">{{ ucfirst($status) }}</option>@endforeach</select></div>
                <div class="col-md-2"><label class="form-label" for="vrKey">Key pressed</label><input class="form-control" id="vrKey" name="dtmf" maxlength="64"></div>
                <div class="col-md-2"><label class="form-label" for="vrFrom">From</label><input class="form-control" type="date" id="vrFrom" name="from"></div>
                <div class="col-md-3"><label class="form-label" for="vrTo">To</label><input class="form-control" type="date" id="vrTo" name="to"></div>
            </div><div class="d-flex flex-wrap gap-2 mt-3"><button class="btn btn-primary">Apply filters</button><button type="reset" class="btn btn-outline-secondary">Clear</button><button type="button" class="btn btn-outline-primary" data-voice-action="export">Download CSV</button></div></form>
            <p class="small text-muted">Accepted is not answered. Call outcomes, timestamps and charges come from provider callbacks. Credits shown are provider charges, not your Dhanode wallet.</p><div id="voiceReportRows"></div>
        </section>
    </div>
</div>
<div class="modal fade" id="voiceModal" tabindex="-1" aria-labelledby="voiceModalTitle" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-scrollable"><form class="modal-content" id="voiceModalForm"><div class="modal-header"><h2 class="modal-title" id="voiceModalTitle"></h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body"><div id="voiceModalFields"></div><div id="voiceModalError" class="text-danger mt-3" role="alert"></div></div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button><button class="btn btn-primary" id="voiceModalSave">Save</button></div></form></div></div>
@endunless
@endsection
@if($voiceReady ?? false)
@push('scripts')<script defer src="{{ asset('admin/assets/js/voice-workspace.js') }}?v=2"></script>@endpush
@endif
