@extends('admin-panel.layout')
@section('title', 'Lead Profile - ' . (trim(($lead->first_name ?? '') . ' ' . ($lead->last_name ?? '')) ?: $lead->public_id))

@section('content')
<style>
/* Page Layout & Header */
.lead-page-container {
    display: flex;
    flex-direction: column;
    gap: 20px;
}

.breadcrumbs {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 12px;
    font-weight: 600;
    color: var(--muted, #64748b);
    margin-bottom: 4px;
}
.breadcrumbs a {
    color: var(--muted, #64748b);
    text-decoration: none;
    transition: color 0.15s;
}
.breadcrumbs a:hover {
    color: var(--blue, #2563eb);
}

/* Header Top Bar */
.lead-top-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
}
.lead-action-btns {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}
.btn-action-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 7px 14px;
    border-radius: 9999px;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
    transition: all 0.2s ease;
    border: 1px solid transparent;
}
.btn-action-back {
    background: #ffffff;
    color: #475569;
    border-color: #cbd5e1;
}
.btn-action-back:hover {
    background: #f1f5f9;
    color: #1e293b;
}
.btn-action-wa {
    background: #25d366;
    color: #ffffff;
}
.btn-action-wa:hover {
    background: #1eb956;
    color: #ffffff;
    box-shadow: 0 4px 12px rgba(37, 211, 102, 0.35);
}
.btn-action-call {
    background: #2563eb;
    color: #ffffff;
}
.btn-action-call:hover {
    background: #1d4ed8;
    color: #ffffff;
    box-shadow: 0 4px 12px rgba(37, 99, 235, 0.35);
}

/* Master Lead Profile Header Card */
.lead-profile-header-card {
    background: #ffffff;
    border-radius: 18px;
    padding: 24px;
    box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.05), 0 1px 3px rgba(15, 23, 42, 0.03);
    border: 1px solid #edf2f7;
    position: relative;
    overflow: hidden;
}
.lead-profile-header-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: linear-gradient(90deg, #2563eb 0%, #3b82f6 35%, #8b5cf6 70%, #ec4899 100%);
}

.profile-main-strip {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 20px;
    flex-wrap: wrap;
    margin-bottom: 20px;
}
.profile-identity {
    display: flex;
    align-items: center;
    gap: 18px;
}
.profile-avatar {
    width: 64px;
    height: 64px;
    border-radius: 18px;
    background: linear-gradient(135deg, #3b82f6 0%, #1d4ed8 100%);
    color: #ffffff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 24px;
    font-weight: 800;
    letter-spacing: -0.5px;
    box-shadow: 0 6px 16px rgba(37, 99, 235, 0.25);
    flex-shrink: 0;
}
.profile-name-area {
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.profile-name-row {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}
.profile-name {
    font-size: 22px;
    font-weight: 800;
    color: var(--navy, #0f172a);
    margin: 0;
    line-height: 1.2;
}
.profile-company {
    font-size: 14px;
    font-weight: 600;
    color: #64748b;
}

.profile-badges-row {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
    margin-top: 4px;
}
.badge-item {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 3px 10px;
    border-radius: 9999px;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.02em;
    text-transform: uppercase;
}
.badge-stage {
    background: #eff6ff;
    color: #1d4ed8;
    border: 1px solid #bfdbfe;
}
.badge-hot {
    background: #fee2e2;
    color: #dc2626;
    border: 1px solid #fecaca;
}
.badge-warm {
    background: #ffedd5;
    color: #ea580c;
    border: 1px solid #fed7aa;
}
.badge-cold {
    background: #e0f2fe;
    color: #0284c7;
    border: 1px solid #bae6fd;
}
.badge-status-won {
    background: #dcfce7;
    color: #15803d;
    border: 1px solid #bbf7d0;
}
.badge-status-lost {
    background: #fef2f2;
    color: #b91c1c;
    border: 1px solid #fecaca;
}
.badge-status-active {
    background: #f1f5f9;
    color: #334155;
    border: 1px solid #e2e8f0;
}
.badge-source {
    background: #f5f3ff;
    color: #6d28d9;
    border: 1px solid #ddd6fe;
}

/* Quick Metrics Row in Header */
.profile-metrics-strip {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 14px;
    padding-top: 16px;
    border-top: 1px solid #f1f5f9;
}
.metric-box {
    display: flex;
    flex-direction: column;
    gap: 2px;
}
.metric-label {
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.03em;
}
.metric-val {
    font-size: 14px;
    font-weight: 700;
    color: #1e293b;
}
.metric-val a {
    color: var(--blue, #2563eb);
    text-decoration: none;
}
.metric-val a:hover {
    text-decoration: underline;
}

/* Pipeline Stepper */
.pipeline-track-card {
    background: #ffffff;
    border-radius: 16px;
    padding: 16px 20px;
    box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.04);
    border: 1px solid #edf2f7;
}
.stage-stepper {
    display: flex;
    align-items: center;
    gap: 8px;
    overflow-x: auto;
    padding: 4px 0;
}
.stage-step {
    flex: 1;
    min-width: 130px;
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    position: relative;
    padding: 8px 10px;
    background: #f8fafc;
    border-radius: 12px;
    border: 1px solid #e2e8f0;
    transition: all 0.2s ease;
}
.stage-step.active {
    background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
    border-color: #3b82f6;
    box-shadow: 0 4px 12px rgba(59, 130, 246, 0.15);
}
.stage-step.completed {
    background: #f0fdf4;
    border-color: #bbf7d0;
}
.stage-step .step-dot {
    width: 20px;
    height: 20px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 10px;
    font-weight: 800;
    margin-bottom: 4px;
    background: #cbd5e1;
    color: #475569;
}
.stage-step.active .step-dot {
    background: #2563eb;
    color: #ffffff;
    box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.2);
}
.stage-step.completed .step-dot {
    background: #16a34a;
    color: #ffffff;
}
.stage-step .step-label {
    font-size: 11px;
    font-weight: 700;
    color: #334155;
    line-height: 1.2;
}
.stage-step.active .step-label {
    color: #1d4ed8;
}

/* Modern Tab Navigation Bar */
.lead-nav-tabs {
    display: flex;
    align-items: center;
    gap: 8px;
    background: #ffffff;
    padding: 8px;
    border-radius: 16px;
    box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.04);
    border: 1px solid #edf2f7;
    overflow-x: auto;
}
.lead-tab-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 10px 18px;
    border-radius: 12px;
    font-size: 13px;
    font-weight: 700;
    color: #64748b;
    background: transparent;
    border: none;
    cursor: pointer;
    transition: all 0.2s ease;
    white-space: nowrap;
    text-decoration: none;
}
.lead-tab-btn:hover {
    color: #1e293b;
    background: #f8fafc;
}
.lead-tab-btn.active {
    background: #2563eb;
    color: #ffffff;
    box-shadow: 0 4px 12px rgba(37, 99, 235, 0.25);
}
.tab-badge {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 2px 7px;
    border-radius: 9999px;
    font-size: 11px;
    font-weight: 800;
    background: #f1f5f9;
    color: #475569;
}
.lead-tab-btn.active .tab-badge {
    background: rgba(255, 255, 255, 0.25);
    color: #ffffff;
}

/* Tab Panes */
.lead-tab-pane {
    display: none;
    animation: fadeInTab 0.2s ease;
}
.lead-tab-pane.active {
    display: block;
}
@keyframes fadeInTab {
    from { opacity: 0; transform: translateY(4px); }
    to { opacity: 1; transform: translateY(0); }
}

/* General Card Styles for Tab Contents */
.content-card {
    background: #ffffff;
    border-radius: 16px;
    padding: 22px;
    box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.04);
    border: 1px solid #edf2f7;
    margin-bottom: 20px;
}
.content-card:last-child {
    margin-bottom: 0;
}
.card-section-title {
    font-size: 15px;
    font-weight: 800;
    color: var(--navy, #0f172a);
    margin: 0 0 16px 0;
    display: flex;
    align-items: center;
    gap: 8px;
}
.card-section-title svg {
    color: var(--blue, #2563eb);
}

/* Tables & Meta Rows */
.profile-meta-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 20px;
}
@media (max-width: 900px) {
    .profile-meta-grid {
        grid-template-columns: 1fr;
    }
}
.detail-table {
    width: 100%;
    border-collapse: collapse;
}
.detail-table tr td, .detail-table tr th {
    padding: 10px 8px;
    border-bottom: 1px solid #f1f5f9;
    font-size: 13px;
    vertical-align: middle;
}
.detail-table th {
    width: 32%;
    color: #64748b;
    font-weight: 600;
    text-align: left;
}
.detail-table td {
    color: #1e293b;
}

/* WhatsApp Chat Interface */
.chat-container {
    display: flex;
    flex-direction: column;
    background: #efeae2;
    border-radius: 16px;
    overflow: hidden;
    border: 1px solid #cbd5e1;
    box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.06);
}
.chat-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 14px 20px;
    background: #075e54;
    color: #ffffff;
}
.chat-contact-info {
    display: flex;
    align-items: center;
    gap: 12px;
}
.chat-avatar {
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: #128c7e;
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 700;
    font-size: 16px;
    color: #ffffff;
}
.chat-contact-name {
    font-size: 15px;
    font-weight: 700;
    line-height: 1.2;
}
.chat-contact-sub {
    font-size: 12px;
    opacity: 0.85;
}
.chat-stream-box {
    padding: 20px;
    min-height: 380px;
    max-height: 580px;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    gap: 12px;
    background-image: radial-gradient(rgba(0,0,0,0.04) 1px, transparent 0);
    background-size: 16px 16px;
}
.chat-bubble-row {
    display: flex;
    width: 100%;
}
.chat-bubble-row.inbound {
    justify-content: flex-start;
}
.chat-bubble-row.outbound {
    justify-content: flex-end;
}
.chat-bubble {
    max-width: 72%;
    padding: 10px 14px;
    border-radius: 10px;
    position: relative;
    font-size: 13px;
    line-height: 1.5;
    box-shadow: 0 1px 2px rgba(0,0,0,0.12);
    word-break: break-word;
}
.chat-bubble.inbound {
    background: #ffffff;
    color: #111827;
    border-top-left-radius: 2px;
}
.chat-bubble.outbound {
    background: #d9fdd3;
    color: #111827;
    border-top-right-radius: 2px;
}
.chat-sender-name {
    font-size: 11px;
    font-weight: 700;
    color: #0369a1;
    margin-bottom: 3px;
}
.chat-bubble.outbound .chat-sender-name {
    color: #059669;
    text-align: right;
}
.chat-body-text {
    white-space: pre-wrap;
}
.chat-meta {
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 4px;
    font-size: 10px;
    color: #64748b;
    margin-top: 4px;
}
.chat-tick {
    color: #3b82f6;
    font-weight: bold;
    font-size: 11px;
}

/* AI Summary Specifics */
.ai-kpi-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
    gap: 16px;
    margin-bottom: 20px;
}
.ai-kpi-card {
    background: #f8fafc;
    border-radius: 12px;
    padding: 16px;
    border: 1px solid #f1f5f9;
    display: flex;
    flex-direction: column;
    gap: 4px;
}
.ai-kpi-card .kpi-num {
    font-size: 26px;
    font-weight: 800;
}

/* Activity Stream */
.activity-stream {
    position: relative;
    padding-left: 28px;
}
.activity-stream::before {
    content: '';
    position: absolute;
    top: 4px;
    bottom: 4px;
    left: 9px;
    width: 2px;
    background: #e2e8f0;
}
.activity-item {
    position: relative;
    margin-bottom: 20px;
}
.activity-item:last-child {
    margin-bottom: 0;
}
.activity-node {
    position: absolute;
    left: -28px;
    top: 2px;
    width: 20px;
    height: 20px;
    border-radius: 50%;
    background: #3b82f6;
    border: 3px solid #ffffff;
    box-shadow: 0 0 0 1px #cbd5e1;
}
.activity-content {
    background: #f8fafc;
    border: 1px solid #f1f5f9;
    border-radius: 12px;
    padding: 14px 16px;
}

/* Remarks Form & Cards */
.remark-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 16px;
    margin-bottom: 12px;
    transition: all 0.2s ease;
}
.remark-card.pinned {
    background: #fffbeb;
    border-color: #fde68a;
    box-shadow: 0 2px 8px rgba(245, 158, 11, 0.1);
}
.remark-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 8px;
    flex-wrap: wrap;
    gap: 8px;
}
.remark-user-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-weight: 700;
    font-size: 13px;
    color: #1e293b;
}

.empty-state {
    text-align: center;
    padding: 40px 20px;
    color: #64748b;
}
.empty-state svg {
    margin-bottom: 10px;
    opacity: 0.4;
}
.empty-state h4 {
    font-size: 15px;
    font-weight: 700;
    color: #334155;
    margin: 0 0 4px 0;
}
.empty-state p {
    font-size: 13px;
    margin: 0;
}
.btn-action-view {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid #d4e5fb;
    background: #eef5ff;
    color: #1677ff;
    cursor: pointer;
    transition: all 0.2s ease;
    text-decoration: none;
}
.btn-action-view:hover {
    background: #1677ff;
    color: #ffffff;
    border-color: #1677ff;
    transform: translateY(-2px);
    box-shadow: 0 4px 10px rgba(22, 119, 255, 0.3);
}
</style>

<div class="lead-page-container">

    <!-- Top Navigation Bar & Action Buttons -->
    <div class="lead-top-bar">
        <div>
            <div class="breadcrumbs">
                <a href="{{ route('platform-admin.dashboard') }}">Dashboard</a>
                <span>/</span>
                <a href="{{ route('platform-admin.leads.index') }}">Leads Directory</a>
                <span>/</span>
                <span style="color:var(--blue, #2563eb);">{{ $lead->public_id }}</span>
            </div>
            <h1 style="margin:0; font-size:20px; font-weight:800; color:var(--navy, #0f172a);">
                Lead Profile & Account Workspace
            </h1>
        </div>
        <div class="lead-action-btns">
            <a href="{{ route('platform-admin.leads.index') }}" class="btn-action-pill btn-action-back">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                Back to Leads
            </a>
            @if(!empty($lead->mobile))
                <?php
                    $cleanPhone = preg_replace('/[^0-9]/', '', ($lead->mobile_country_code ?? '') . $lead->mobile);
                ?>
                <a href="https://wa.me/{{ $cleanPhone }}" target="_blank" rel="noopener noreferrer" class="btn-action-pill btn-action-wa" title="Open WhatsApp Chat">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><path d="M12.031 6.172c-3.181 0-5.767 2.586-5.768 5.766-.001 1.298.38 2.27 1.019 3.287l-.711 2.598 2.664-.699c.97.529 1.769.782 2.796.782 3.185 0 5.77-2.587 5.77-5.766.001-3.182-2.585-5.768-5.77-5.768zm0-2.172c4.418 0 8 3.582 8 8 0 1.545-.443 2.99-1.22 4.218l1.189 4.34-4.457-1.169c-1.171.724-2.552 1.139-4.023 1.139-4.418 0-8-3.582-8-8 0-4.418 3.582-8 8-8z"/></svg>
                    WhatsApp Chat
                </a>
                <a href="tel:{{ $lead->mobile_country_code }}{{ $lead->mobile }}" class="btn-action-pill btn-action-call" title="Call Lead">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                    Call
                </a>
            @endif
        </div>
    </div>

    @if(session('success'))
        <div style="background:#ecfdf5; border:1px solid #a7f3d0; color:#065f46; padding:12px 16px; border-radius:12px; font-size:13px; font-weight:600; display:flex; align-items:center; gap:8px;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>
            {{ session('success') }}
        </div>
    @endif

    <!-- MASTER LEAD PROFILE HEADER CARD -->
    <div class="lead-profile-header-card">
        <div class="profile-main-strip">
            <div class="profile-identity">
                <div class="profile-avatar">
                    <?php
                        $fullName = trim(($lead->first_name ?? '') . ' ' . ($lead->last_name ?? ''));
                        $words = preg_split('/\s+/', $fullName);
                        $initials = '';
                        if (!empty($words[0])) $initials .= mb_substr($words[0], 0, 1);
                        if (!empty($words[1])) $initials .= mb_substr($words[1], 0, 1);
                        if ($initials === '') $initials = 'LD';
                    ?>
                    {{ strtoupper($initials) }}
                </div>
                <div class="profile-name-area">
                    <div class="profile-name-row">
                        <h2 class="profile-name">{{ $fullName ?: 'Unnamed Lead' }}</h2>
                        @if(!empty($lead->company_name))
                            <span class="profile-company">({{ $lead->company_name }})</span>
                        @endif
                        <code style="font-size:11px; background:#f1f5f9; padding:2px 6px; border-radius:6px; color:#475569;">{{ $lead->public_id }}</code>
                    </div>

                    <div class="profile-badges-row">
                        <!-- Stage Badge -->
                        @if(!empty($lead->stage_name))
                            <span class="badge-item badge-stage">
                                <span style="display:inline-block; width:7px; height:7px; border-radius:50%; background:{{ $lead->stage_color ?? '#2563eb' }};"></span>
                                {{ $lead->stage_name }}
                            </span>
                        @endif

                        <!-- AI Temperature -->
                        @if(!empty($lead->ai_temperature))
                            <?php $t = strtoupper($lead->ai_temperature); ?>
                            <span class="badge-item {{ $t === 'HOT' ? 'badge-hot' : ($t === 'WARM' ? 'badge-warm' : 'badge-cold') }}">
                                @if($t === 'HOT') 🔥 @elseif($t === 'WARM') ⚡ @else ❄️ @endif
                                {{ $t }}
                            </span>
                        @endif

                        <!-- Status Badge -->
                        @if($lead->converted_at)
                            <span class="badge-item badge-status-won">Won / Converted</span>
                        @elseif($lead->lost_at)
                            <span class="badge-item badge-status-lost">Lost</span>
                        @else
                            <span class="badge-item badge-status-active">Active Opportunity</span>
                        @endif

                        <!-- Priority Badge -->
                        @if(!empty($lead->priority))
                            <span class="badge-item" style="background:#f8fafc; color:#475569; border:1px solid #cbd5e1;">
                                {{ strtoupper($lead->priority) }} PRIORITY
                            </span>
                        @endif

                        <!-- Source Badge -->
                        @if(!empty($lead->source_name))
                            <span class="badge-item badge-source">
                                📡 {{ $lead->source_name }}
                            </span>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Header Quick Stats Pill -->
            <div style="display:flex; gap:16px; align-items:center;">
                <div style="text-align:right;">
                    <div style="font-size:11px; font-weight:700; color:#64748b; text-transform:uppercase;">AI Score</div>
                    <div style="font-size:22px; font-weight:900; color:var(--blue, #2563eb);">
                        {{ number_format($lead->ai_score ?? 0, 1) }}
                    </div>
                </div>
                <div style="height:32px; width:1px; background:#e2e8f0;"></div>
                <div style="text-align:right;">
                    <div style="font-size:11px; font-weight:700; color:#64748b; text-transform:uppercase;">Estimated Value</div>
                    <div style="font-size:18px; font-weight:800; color:#059669;">
                        @if($lead->budget_max_minor || $lead->budget_min_minor)
                            {{ $lead->currency ?? '₹' }} {{ number_format(($lead->budget_max_minor ?: $lead->budget_min_minor)/100) }}
                        @else
                            <span style="color:#94a3b8; font-size:14px;">Open</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <!-- Quick Information Strip -->
        <div class="profile-metrics-strip">
            <div class="metric-box">
                <span class="metric-label">Mobile Number</span>
                <span class="metric-val">
                    @if(!empty($lead->mobile))
                        <a href="tel:{{ $lead->mobile_country_code }}{{ $lead->mobile }}">
                            {{ $lead->mobile_country_code }} {{ $lead->mobile }}
                        </a>
                    @else
                        <span style="color:#94a3b8;">Not specified</span>
                    @endif
                </span>
            </div>
            <div class="metric-box">
                <span class="metric-label">Email Address</span>
                <span class="metric-val">
                    @if(!empty($lead->email))
                        <a href="mailto:{{ $lead->email }}">{{ $lead->email }}</a>
                    @else
                        <span style="color:#94a3b8;">Not specified</span>
                    @endif
                </span>
            </div>
            <div class="metric-box">
                <span class="metric-label">Assigned Agent</span>
                <span class="metric-val">
                    {{ $lead->assigned_user_name ?? 'Unassigned' }}
                </span>
            </div>
            <div class="metric-box">
                <span class="metric-label">Business Tenant</span>
                <span class="metric-val">
                    @if(!empty($lead->business_public_id))
                        <a href="{{ route('platform-admin.businesses.show', $lead->business_public_id) }}">
                            {{ $lead->business_name }}
                        </a>
                    @else
                        {{ $lead->business_name ?? 'N/A' }}
                    @endif
                </span>
            </div>
            <div class="metric-box">
                <span class="metric-label">Lead Age</span>
                <span class="metric-val" title="{{ \Carbon\Carbon::parse($lead->created_at)->format('d M Y, h:i A') }}">
                    {{ \Carbon\Carbon::parse($lead->created_at)->diffForHumans(null, true) }} old
                </span>
            </div>
        </div>
    </div>

    <!-- PIPELINE STAGE TRACKER (Visual Progression) -->
    @if(isset($pipelineStages) && $pipelineStages->isNotEmpty())
        <div class="pipeline-track-card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; flex-wrap:wrap; gap:8px;">
                <div style="font-size:12px; font-weight:800; color:#334155; text-transform:uppercase; letter-spacing:0.03em; display:flex; align-items:center; gap:6px;">
                    <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline></svg>
                    Pipeline Track: <span style="color:var(--blue, #2563eb);">{{ $lead->pipeline_name ?? 'Sales Workflow' }}</span>
                </div>
                <div style="font-size:11px; color:#64748b;">
                    Stage Progression Status
                </div>
            </div>

            <?php
                $currentFound = false;
                $currentIndex = 0;
                foreach($pipelineStages as $idx => $st) {
                    if ($st->id == $lead->stage_id) {
                        $currentIndex = $idx;
                        $currentFound = true;
                        break;
                    }
                }
            ?>

            <div class="stage-stepper">
                @foreach($pipelineStages as $index => $stage)
                    <?php
                        $isCurrent = ($stage->id == $lead->stage_id);
                        $isPassed = ($currentFound && $index < $currentIndex) || ($lead->converted_at && !$isCurrent);
                    ?>
                    <div class="stage-step {{ $isCurrent ? 'active' : ($isPassed ? 'completed' : '') }}">
                        <div class="step-dot">
                            @if($isPassed)
                                &check;
                            @else
                                {{ $loop->iteration }}
                            @endif
                        </div>
                        <span class="step-label">{{ $stage->name }}</span>
                        @if($isCurrent)
                            <span style="font-size:9px; color:#2563eb; font-weight:800; margin-top:2px;">CURRENT</span>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- TAB NAVIGATION BAR -->
    <div class="lead-nav-tabs" role="tablist">
        <button type="button" class="lead-tab-btn active" data-target="tab-overview">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="16" x2="12" y2="12"></line><line x1="12" y1="8" x2="12.01" y2="8"></line></svg>
            Overview
        </button>

        <button type="button" class="lead-tab-btn" data-target="tab-chat">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path></svg>
            Chat
            <span class="tab-badge">{{ count($chatMessages) }}</span>
        </button>

        <button type="button" class="lead-tab-btn" data-target="tab-ai-summary">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
            AI Summary
            <span class="tab-badge">{{ number_format($lead->ai_score ?? 0, 1) }}</span>
        </button>

        <button type="button" class="lead-tab-btn" data-target="tab-activity">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
            Activity
            <span class="tab-badge">{{ count($activities) + count($followups) + count($assignments) }}</span>
        </button>

        <button type="button" class="lead-tab-btn" data-target="tab-remarks">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
            Remarks
            <span class="tab-badge">{{ count($remarks) }}</span>
        </button>
    </div>

    <!-- ================================================================= -->
    <!-- TAB 1: OVERVIEW PANE -->
    <!-- ================================================================= -->
    <div class="lead-tab-pane active" id="tab-overview">
        <div class="profile-meta-grid">
            <!-- Contact & Personal Details -->
            <div class="content-card">
                <h3 class="card-section-title">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                    Contact & Lead Identity
                </h3>
                <table class="detail-table">
                    <tr>
                        <th>Full Name:</th>
                        <td><b>{{ $fullName ?: 'N/A' }}</b></td>
                    </tr>
                    <tr>
                        <th>Company Name:</th>
                        <td>{{ $lead->company_name ?: 'Individual Client' }}</td>
                    </tr>
                    <tr>
                        <th>Phone Number:</th>
                        <td>
                            @if(!empty($lead->mobile))
                                <a href="tel:{{ $lead->mobile_country_code }}{{ $lead->mobile }}" style="font-weight:700; color:var(--blue, #2563eb);">
                                    {{ $lead->mobile_country_code }} {{ $lead->mobile }}
                                </a>
                            @else
                                <span style="color:#94a3b8;">N/A</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>Email Address:</th>
                        <td>
                            @if(!empty($lead->email))
                                <a href="mailto:{{ $lead->email }}" style="color:var(--blue, #2563eb);">
                                    {{ $lead->email }}
                                </a>
                            @else
                                <span style="color:#94a3b8;">N/A</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>Location / City:</th>
                        <td>{{ $lead->location_text ?: 'Not specified' }}</td>
                    </tr>
                    <tr>
                        <th>External Ref ID:</th>
                        <td>{{ $lead->external_lead_id ?: 'Direct / Organic System Intake' }}</td>
                    </tr>
                </table>
            </div>

            <!-- Governance & Assignment -->
            <div class="content-card">
                <h3 class="card-section-title">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="2" width="16" height="20" rx="2"></rect><path d="M9 22v-4h6v4"></path></svg>
                    Business Governance & Routing
                </h3>
                <table class="detail-table">
                    <tr>
                        <th>Business Tenant:</th>
                        <td>
                            @if(!empty($lead->business_public_id))
                                <a href="{{ route('platform-admin.businesses.show', $lead->business_public_id) }}" style="font-weight:700; color:var(--blue, #2563eb);">
                                    {{ $lead->business_name }} &rarr;
                                </a>
                                <div style="font-size:11px; color:#94a3b8;">Tenant ID: {{ $lead->business_public_id }}</div>
                            @else
                                <b>{{ $lead->business_name ?? 'N/A' }}</b>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>Branch Assignment:</th>
                        <td>
                            @if(!empty($lead->branch_public_id))
                                <a href="{{ route('platform-admin.branches.show', $lead->branch_public_id) }}" style="font-weight:600; color:#334155;">
                                    {{ $lead->branch_name }}
                                </a>
                                <div style="font-size:11px; color:#94a3b8;">Branch Code: {{ $lead->branch_code ?? 'N/A' }}</div>
                            @else
                                <span style="color:#94a3b8;">Default Main Branch</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>Assigned Staff:</th>
                        <td>
                            @if(!empty($lead->assigned_user_name))
                                <b>{{ $lead->assigned_user_name }}</b>
                                <div style="font-size:11px; color:#94a3b8;">{{ $lead->assigned_user_email }}</div>
                            @else
                                <span style="color:#94a3b8; font-style:italic;">Unassigned / Open Pool</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>Created By:</th>
                        <td>{{ $lead->creator_user_name ?? 'System Intake' }}</td>
                    </tr>
                    <tr>
                        <th>Intake Date:</th>
                        <td>
                            {{ \Carbon\Carbon::parse($lead->created_at)->format('d M Y, h:i A') }}
                            <div style="font-size:11px; color:#94a3b8;">{{ \Carbon\Carbon::parse($lead->created_at)->diffForHumans() }}</div>
                        </td>
                    </tr>
                    <tr>
                        <th>Last Activity:</th>
                        <td>{{ $lead->last_activity_at ? \Carbon\Carbon::parse($lead->last_activity_at)->diffForHumans() : 'No recent activity' }}</td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Deal & Pipeline Details -->
        <div class="content-card">
            <h3 class="card-section-title">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline></svg>
                Opportunity & Pipeline Deal Details
            </h3>
            <div class="profile-meta-grid">
                <table class="detail-table">
                    <tr>
                        <th>Sales Pipeline:</th>
                        <td><b>{{ $lead->pipeline_name ?? 'Standard Pipeline' }}</b></td>
                    </tr>
                    <tr>
                        <th>Current Stage:</th>
                        <td>
                            <span class="badge-item badge-stage">
                                {{ $lead->stage_name ?? 'Open Stage' }}
                            </span>
                        </td>
                    </tr>
                    <tr>
                        <th>Priority Level:</th>
                        <td><b>{{ $lead->priority ?? 'NORMAL' }}</b></td>
                    </tr>
                </table>
                <table class="detail-table">
                    <tr>
                        <th>Budget Estimate:</th>
                        <td>
                            <b>
                                @if($lead->budget_min_minor || $lead->budget_max_minor)
                                    {{ $lead->currency ?? '₹' }} {{ number_format(($lead->budget_min_minor ?: 0)/100) }} - {{ number_format(($lead->budget_max_minor ?: 0)/100) }}
                                @else
                                    Not specified
                                @endif
                            </b>
                        </td>
                    </tr>
                    <tr>
                        <th>Expected Close:</th>
                        <td>
                            @if(!empty($lead->expected_purchase_at))
                                {{ \Carbon\Carbon::parse($lead->expected_purchase_at)->format('d M Y') }}
                            @else
                                <span style="color:#94a3b8;">Not scheduled</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <th>Scheduled Next Step:</th>
                        <td>
                            @if(!empty($lead->next_followup_at))
                                <b style="color:var(--blue, #2563eb);">{{ \Carbon\Carbon::parse($lead->next_followup_at)->format('d M Y, h:i A') }}</b>
                            @else
                                <span style="color:#94a3b8;">None pending</span>
                            @endif
                        </td>
                    </tr>
                </table>
            </div>
        </div>

        <!-- Requirement Statement -->
        @if(!empty($lead->requirement))
            <div class="content-card">
                <h3 class="card-section-title">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line></svg>
                    Lead Requirement & Inquiry Description
                </h3>
                <div style="font-size:13px; line-height:1.6; color:#334155; white-space:pre-wrap; background:#f8fafc; padding:16px; border-radius:12px; border:1px solid #f1f5f9;">
                    {{ $lead->requirement }}
                </div>
            </div>
        @endif

        <!-- Tags and Custom Fields (if available) -->
        @if((isset($tags) && $tags->isNotEmpty()) || (isset($customFields) && $customFields->isNotEmpty()))
            <div class="content-card">
                <h3 class="card-section-title">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path><line x1="7" y1="7" x2="7.01" y2="7"></line></svg>
                    Lead Tags & Custom Metadata
                </h3>
                @if(isset($tags) && $tags->isNotEmpty())
                    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap; margin-bottom:16px;">
                        <span style="font-size:12px; font-weight:700; color:#64748b;">Tags:</span>
                        @foreach($tags as $tg)
                            <span style="padding:4px 10px; border-radius:9999px; font-size:11px; font-weight:700; background:{{ $tg->color ? $tg->color . '20' : '#eff6ff' }}; color:{{ $tg->color ?: '#2563eb' }}; border:1px solid {{ $tg->color ? $tg->color . '40' : '#bfdbfe' }};">
                                # {{ $tg->name }}
                            </span>
                        @endforeach
                    </div>
                @endif

                @if(isset($customFields) && $customFields->isNotEmpty())
                    <table class="detail-table">
                        @foreach($customFields as $cf)
                            <tr>
                                <th>{{ $cf->field_name }}:</th>
                                <td>{{ $cf->value_text ?: ($cf->value_number ?: ($cf->value_date ?: $cf->value_json)) }}</td>
                            </tr>
                        @endforeach
                    </table>
                @endif
            </div>
        @endif
    </div>

    <!-- ================================================================= -->
    <!-- TAB 2: CHAT PANE (WhatsApp Conversation Stream) -->
    <!-- ================================================================= -->
    <div class="lead-tab-pane" id="tab-chat">
        <div class="chat-container">
            <div class="chat-header">
                <div class="chat-contact-info">
                    <div class="chat-avatar">
                        {{ strtoupper(mb_substr($lead->first_name ?? 'L', 0, 1)) }}
                    </div>
                    <div>
                        <div class="chat-contact-name">
                            {{ $fullName ?: 'Customer' }}
                        </div>
                        <div class="chat-contact-sub">
                            @if(!empty($lead->mobile))
                                {{ $lead->mobile_country_code }} {{ $lead->mobile }}
                            @endif
                            @if(isset($conversation))
                                &bull; Handling Mode: <b>{{ strtoupper($conversation->handling_mode ?? 'HUMAN') }}</b>
                                &bull; Status: <b>{{ strtoupper($conversation->status ?? 'OPEN') }}</b>
                            @endif
                        </div>
                    </div>
                </div>

                <div>
                    @if(!empty($lead->mobile))
                        <a href="https://wa.me/{{ $cleanPhone ?? '' }}" target="_blank" rel="noopener noreferrer" style="background:#128c7e; color:#ffffff; padding:6px 12px; border-radius:8px; font-size:12px; font-weight:700; text-decoration:none;">
                            Open in WhatsApp Web &rarr;
                        </a>
                    @endif
                </div>
            </div>

            <div class="chat-stream-box">
                @if(isset($chatMessages) && $chatMessages->isNotEmpty())
                    @foreach($chatMessages as $msg)
                        <?php
                            $isInbound = ($msg->direction === 'inbound');
                        ?>
                        <div class="chat-bubble-row {{ $isInbound ? 'inbound' : 'outbound' }}">
                            <div class="chat-bubble {{ $isInbound ? 'inbound' : 'outbound' }}">
                                <div class="chat-sender-name">
                                    @if($isInbound)
                                        {{ $fullName ?: 'Lead' }}
                                    @else
                                        @if(($msg->sender_type ?? '') === 'ai')
                                            🤖 AI Assistant
                                        @else
                                            👤 Staff Member
                                        @endif
                                    @endif
                                </div>

                                @if(!empty($msg->text_body))
                                    <div class="chat-body-text">{{ $msg->text_body }}</div>
                                @endif

                                @if(!empty($msg->media_url) && preg_match('#^https?://#i', (string) $msg->media_url))
                                    <div style="margin-top:6px;">
                                        @if(preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', $msg->media_url))
                                            <a href="{{ $msg->media_url }}" target="_blank" rel="noopener noreferrer">
                                                <img src="{{ $msg->media_url }}" alt="Attachment" style="max-width:240px; border-radius:8px; display:block; border:1px solid rgba(0,0,0,0.1);">
                                            </a>
                                        @else
                                            <a href="{{ $msg->media_url }}" target="_blank" rel="noopener noreferrer" style="color:var(--blue, #2563eb); font-weight:600; text-decoration:underline;">
                                                📎 View Media File
                                            </a>
                                        @endif
                                    </div>
                                @endif

                                <div class="chat-meta">
                                    <span>{{ \Carbon\Carbon::parse($msg->created_at)->format('h:i A') }}</span>
                                    @if(!$isInbound)
                                        @if($msg->status === 'read')
                                            <span class="chat-tick" title="Read">✓✓</span>
                                        @elseif($msg->status === 'delivered')
                                            <span style="color:#64748b;" title="Delivered">✓✓</span>
                                        @else
                                            <span style="color:#94a3b8;" title="Sent">✓</span>
                                        @endif
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                @else
                    <div class="empty-state" style="background:#ffffff; border-radius:12px; margin:auto; max-width:400px; padding:32px 20px;">
                        <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#94a3b8" stroke-width="1.5"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path></svg>
                        <h4>No Messages Yet</h4>
                        <p>There are no WhatsApp messages logged for this contact.</p>
                        @if(!empty($lead->mobile))
                            <div style="margin-top:14px;">
                                <a href="https://wa.me/{{ $cleanPhone ?? '' }}" target="_blank" rel="noopener noreferrer" class="btn-action-pill btn-action-wa" style="display:inline-flex;">
                                    Start WhatsApp Conversation
                                </a>
                            </div>
                        @endif
                    </div>
                @endif
            </div>
        </div>
    </div>

    <!-- ================================================================= -->
    <!-- TAB 3: AI SUMMARY PANE -->
    <!-- ================================================================= -->
    <div class="lead-tab-pane" id="tab-ai-summary">
        <!-- AI KPIs -->
        <div class="ai-kpi-grid">
            <div class="ai-kpi-card" style="border-top:3px solid #3b82f6;">
                <span class="metric-label">AI Intelligence Score</span>
                <div class="kpi-num" style="color:#2563eb;">{{ number_format($lead->ai_score ?? 0, 1) }}<span style="font-size:14px; color:#94a3b8;"> / 10</span></div>
                <span style="font-size:11px; color:#64748b;">Final Score: {{ number_format($lead->final_score ?? 0, 1) }}</span>
            </div>

            <div class="ai-kpi-card" style="border-top:3px solid #f59e0b;">
                <span class="metric-label">Temperature Assessment</span>
                <div class="kpi-num" style="font-size:20px; color:#d97706; display:flex; align-items:center; gap:6px;">
                    <?php $temp = strtoupper($lead->ai_temperature ?? 'UNSCORED'); ?>
                    @if($temp === 'HOT') 🔥 HOT @elseif($temp === 'WARM') ⚡ WARM @elseif($temp === 'COLD') ❄️ COLD @else ⏳ {{ $temp }} @endif
                </div>
                <span style="font-size:11px; color:#64748b;">Propensity to convert</span>
            </div>

            <div class="ai-kpi-card" style="border-top:3px solid #10b981;">
                <span class="metric-label">Detected Sentiment</span>
                <div class="kpi-num" style="font-size:20px; color:#059669;">
                    {{ $aiAnalysis->sentiment ?? 'Positive / Engaged' }}
                </div>
                <span style="font-size:11px; color:#64748b;">Conversational tone</span>
            </div>

            <div class="ai-kpi-card" style="border-top:3px solid #8b5cf6;">
                <span class="metric-label">AI Generation Events</span>
                <div class="kpi-num" style="color:#7c3aed;">
                    {{ count($aiGenerations) }}
                </div>
                <span style="font-size:11px; color:#64748b;">Automated AI touchpoints</span>
            </div>
        </div>

        <!-- AI Deep Analysis Section -->
        @if($aiAnalysis)
            <div class="content-card">
                <h3 class="card-section-title">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                    AI Deep Intelligence & Buyer Persona
                </h3>

                @if(!empty($aiAnalysis->summary))
                    <div style="background:#f8fafc; border-left:4px solid #3b82f6; padding:16px; border-radius:0 12px 12px 0; margin-bottom:16px; font-size:13px; line-height:1.6; color:#1e293b;">
                        <b>Executive Summary:</b><br>
                        {{ $aiAnalysis->summary }}
                    </div>
                @endif

                <div class="profile-meta-grid">
                    <table class="detail-table">
                        <tr>
                            <th>Detected Intent:</th>
                            <td><b>{{ $aiAnalysis->intent ?? 'High Purchase Interest' }}</b></td>
                        </tr>
                        <tr>
                            <th>Detected Budget:</th>
                            <td>{{ $aiAnalysis->budget_detected ?: 'Extracted from conversation' }}</td>
                        </tr>
                    </table>
                    <table class="detail-table">
                        <tr>
                            <th>Detected Timeline:</th>
                            <td>{{ $aiAnalysis->timeline_detected ?: 'Immediate / This Week' }}</td>
                        </tr>
                        <tr>
                            <th>Detected Location:</th>
                            <td>{{ $aiAnalysis->location_detected ?: 'Extracted from inquiry' }}</td>
                        </tr>
                    </table>
                </div>

                @if(!empty($aiAnalysis->recommended_action))
                    <div style="margin-top:16px; background:#eff6ff; border:1px solid #bfdbfe; border-radius:12px; padding:14px 16px;">
                        <div style="font-size:12px; font-weight:800; color:#1d4ed8; text-transform:uppercase; margin-bottom:4px;">
                            💡 AI Recommended Next Action:
                        </div>
                        <div style="font-size:13px; color:#1e293b; line-height:1.5;">
                            {{ $aiAnalysis->recommended_action }}
                        </div>
                    </div>
                @endif
            </div>
        @else
            <div class="content-card">
                <h3 class="card-section-title">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                    AI Lead Overview
                </h3>
                <div style="background:#f8fafc; border:1px solid #f1f5f9; border-radius:12px; padding:16px; font-size:13px; line-height:1.6; color:#334155;">
                    This lead has been scored with temperature <b>{{ strtoupper($lead->ai_temperature ?? 'UNSCORED') }}</b> and AI score <b>{{ number_format($lead->ai_score ?? 0, 1) }}</b>. 
                    Deep neural text summary generation is performed automatically upon new customer inbound messages.
                </div>
            </div>
        @endif

        <!-- Associated AI Generations -->
        @if(isset($aiGenerations) && $aiGenerations->isNotEmpty())
            <div class="content-card">
                <h3 class="card-section-title">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="23 7 16 12 23 17 23 7"></polygon><rect x="1" y="5" width="15" height="14" rx="2" ry="2"></rect></svg>
                    Associated AI Operations & Generative Tasks ({{ count($aiGenerations) }})
                </h3>
                <div style="overflow-x:auto;">
                    <table class="detail-table">
                        <thead>
                            <tr style="background:#f8fafc;">
                                <th>Public ID</th>
                                <th>Generation Type</th>
                                <th>Status</th>
                                <th>Credits Charged</th>
                                <th>Date</th>
                                <th style="text-align:right;">Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($aiGenerations as $gen)
                                <tr>
                                    <td><code>{{ $gen->public_id }}</code></td>
                                    <td><b>{{ strtoupper($gen->generation_type) }}</b></td>
                                    <td>
                                        <span class="badge {{ $gen->status }}">{{ strtoupper($gen->status) }}</span>
                                    </td>
                                    <td>{{ $gen->credits_charged }} credits</td>
                                    <td>{{ \Carbon\Carbon::parse($gen->created_at)->diffForHumans() }}</td>
                                    <td style="text-align:right;">
                                        <a href="{{ route('platform-admin.ai-requests.show', $gen->public_id) }}" class="btn-action-view" title="View AI Request Details">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>

    <!-- ================================================================= -->
    <!-- TAB 4: ACTIVITY PANE (Timeline, Follow-ups, Assignments) -->
    <!-- ================================================================= -->
    <div class="lead-tab-pane" id="tab-activity">
        <!-- Scheduled Follow-ups & Reminders -->
        <div class="content-card">
            <h3 class="card-section-title">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                Scheduled Follow-ups & Tasks ({{ count($followups) }})
            </h3>
            @if(count($followups) > 0)
                <div style="overflow-x:auto;">
                    <table class="detail-table">
                        <thead>
                            <tr style="background:#f8fafc;">
                                <th>Type</th>
                                <th>Scheduled At</th>
                                <th>Status</th>
                                <th>Assigned Agent</th>
                                <th>Notes / Instructions</th>
                                <th>Created By</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($followups as $fu)
                                <tr>
                                    <td>
                                        <?php $type = strtolower($fu->followup_type ?? $fu->type ?? 'task'); ?>
                                        <span class="badge-item" style="background:#eff6ff; color:#1d4ed8;">
                                            @if($type === 'call') 📞 @elseif($type === 'whatsapp') 💬 @elseif($type === 'email') ✉️ @elseif($type === 'meeting') 🤝 @else 📌 @endif
                                            {{ strtoupper($fu->followup_type ?? $fu->type ?? 'TASK') }}
                                        </span>
                                    </td>
                                    <td>
                                        <b>{{ $fu->scheduled_at ? \Carbon\Carbon::parse($fu->scheduled_at)->format('d M Y, h:i A') : 'N/A' }}</b>
                                        <div style="font-size:11px; color:#64748b;">
                                            {{ $fu->scheduled_at ? \Carbon\Carbon::parse($fu->scheduled_at)->diffForHumans() : '' }}
                                        </div>
                                    </td>
                                    <td>
                                        <?php $st = strtoupper($fu->status ?? 'PENDING'); ?>
                                        <span class="badge {{ $st === 'COMPLETED' ? 'active' : ($st === 'MISSED' || $st === 'CANCELLED' ? 'failed' : '') }}" style="font-size:11px;">
                                            {{ $st }}
                                        </span>
                                    </td>
                                    <td><b>{{ $fu->assigned_user_name ?? 'Unassigned' }}</b></td>
                                    <td>
                                        <div style="font-size:12px; color:#334155;">{{ $fu->notes ?: 'No notes' }}</div>
                                        @if(!empty($fu->outcome))
                                            <div style="font-size:11px; color:#059669; margin-top:2px;"><b>Outcome:</b> {{ $fu->outcome }}</div>
                                        @endif
                                    </td>
                                    <td style="font-size:12px; color:#64748b;">{{ $fu->creator_name ?? 'System' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="empty-state">
                    <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                    <h4>No Scheduled Follow-ups</h4>
                    <p>There are no pending reminder tasks scheduled for this lead.</p>
                </div>
            @endif
        </div>

        <!-- Activity Audit Stream -->
        <div class="content-card">
            <h3 class="card-section-title">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 14 10"></polyline></svg>
                Lead Activity Audit Timeline ({{ count($activities) }})
            </h3>
            @if(count($activities) > 0)
                <div class="activity-stream">
                    @foreach($activities as $act)
                        <div class="activity-item">
                            <div class="activity-node"></div>
                            <div class="activity-content">
                                <div style="display:flex; justify-content:space-between; align-items:flex-start; gap:10px; margin-bottom:4px;">
                                    <span style="font-weight:700; font-size:13px; color:var(--navy, #0f172a);">
                                        {{ ($act->subject ?? null) ?: ucwords(str_replace('_', ' ', $act->activity_type ?? 'Activity')) }}
                                    </span>
                                    <span style="font-size:11px; color:#64748b; white-space:nowrap;">
                                        {{ !empty($act->activity_at) ? \Carbon\Carbon::parse($act->activity_at)->format('d M Y, h:i A') : '' }}
                                        ({{ !empty($act->activity_at) ? \Carbon\Carbon::parse($act->activity_at)->diffForHumans() : '' }})
                                    </span>
                                </div>
                                @if(!empty($act->description))
                                    <div style="font-size:12px; color:#475569; margin-bottom:6px; line-height:1.5;">
                                        {{ $act->description }}
                                    </div>
                                @endif
                                <div style="display:flex; align-items:center; gap:8px; font-size:11px; color:#64748b;">
                                    <span>Type: <b>{{ strtoupper($act->activity_type ?? 'EVENT') }}</b></span>
                                    @if(!empty($act->actor_name))
                                        <span>&bull; Actor: <b>{{ $act->actor_name }}</b></span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="empty-state">
                    <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
                    <h4>No Activity Logged</h4>
                    <p>Stage transitions, updates, and interactions will be recorded here.</p>
                </div>
            @endif
        </div>

        <!-- Assignments History -->
        @if(count($assignments) > 0)
            <div class="content-card">
                <h3 class="card-section-title">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="8.5" cy="7" r="4"></circle><polyline points="17 11 19 13 23 9"></polyline></svg>
                    Lead Assignment & Routing History ({{ count($assignments) }})
                </h3>
                <div style="overflow-x:auto;">
                    <table class="detail-table">
                        <thead>
                            <tr style="background:#f8fafc;">
                                <th>Assigned To</th>
                                <th>Previous Agent</th>
                                <th>Assigned By</th>
                                <th>Reason</th>
                                <th>Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($assignments as $asg)
                                <tr>
                                    <td><b style="color:var(--blue, #2563eb);">{{ $asg->to_user_name ?? 'Staff Agent' }}</b></td>
                                    <td>{{ $asg->from_user_name ?: 'Initial Queue' }}</td>
                                    <td>{{ $asg->assigner_name ?? 'System Auto' }}</td>
                                    <td><span style="font-size:12px; color:#475569;">{{ $asg->reason ?: 'Standard assignment' }}</span></td>
                                    <td>
                                        <b>{{ $asg->assigned_at ? \Carbon\Carbon::parse($asg->assigned_at)->format('d M Y, h:i A') : 'N/A' }}</b>
                                        <div style="font-size:11px; color:#94a3b8;">{{ $asg->assigned_at ? \Carbon\Carbon::parse($asg->assigned_at)->diffForHumans() : '' }}</div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>

    <!-- ================================================================= -->
    <!-- TAB 5: REMARKS PANE (Team Notes & New Remark Submission) -->
    <!-- ================================================================= -->
    <div class="lead-tab-pane" id="tab-remarks">
        <!-- Add New Remark Form -->
        <div class="content-card">
            <h3 class="card-section-title">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                Add Internal Remark / Note
            </h3>
            <form action="{{ route('platform-admin.leads.remarks.store', $lead->public_id) }}" method="POST">
                @csrf
                <div style="margin-bottom:12px;">
                    <textarea name="remark" rows="3" required placeholder="Write internal team notes, observations, or followup remarks for this lead..." style="width:100%; border:1px solid #cbd5e1; border-radius:10px; padding:12px; font-size:13px; font-family:inherit; resize:vertical; outline:none; box-sizing:border-box;"></textarea>
                </div>
                <div style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
                    <div style="display:flex; align-items:center; gap:16px;">
                        <label style="display:flex; align-items:center; gap:6px; font-size:12px; font-weight:600; color:#475569; cursor:pointer;">
                            <input type="checkbox" name="is_pinned" value="1">
                            📌 Pin this remark to top
                        </label>
                        <select name="visibility" style="border:1px solid #cbd5e1; border-radius:8px; padding:6px 10px; font-size:12px; color:#475569; background:#ffffff;">
                            <option value="internal">Internal Team Only</option>
                            <option value="public">Shared / Public</option>
                            <option value="private">Private / Confidential</option>
                        </select>
                    </div>
                    <button type="submit" class="btn-action-pill btn-action-call" style="cursor:pointer; border:none; padding:8px 18px;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        Post Remark
                    </button>
                </div>
            </form>
        </div>

        <!-- Remarks Feed -->
        <div class="content-card">
            <h3 class="card-section-title">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                Internal Team Remarks & Notes ({{ count($remarks) }})
            </h3>

            @if(isset($remarks) && count($remarks) > 0)
                <div>
                    @foreach($remarks as $rem)
                        <div class="remark-card {{ $rem->is_pinned ? 'pinned' : '' }}">
                            <div class="remark-header">
                                <div class="remark-user-badge">
                                    <span style="width:26px; height:26px; border-radius:50%; background:#e2e8f0; display:inline-flex; align-items:center; justify-content:center; font-size:11px; font-weight:700; color:#475569;">
                                        {{ strtoupper(mb_substr($rem->user_name ?? 'S', 0, 1)) }}
                                    </span>
                                    <span>{{ $rem->user_name ?? 'Staff Member' }}</span>
                                    @if($rem->is_pinned)
                                        <span style="font-size:11px; font-weight:800; background:#fef3c7; color:#b45309; padding:2px 6px; border-radius:6px;">📌 PINNED</span>
                                    @endif
                                    @if(!empty($rem->visibility) && $rem->visibility !== 'internal')
                                        <span style="font-size:10px; background:#f1f5f9; color:#64748b; padding:2px 6px; border-radius:6px; text-transform:uppercase;">{{ $rem->visibility }}</span>
                                    @endif
                                </div>
                                <span style="font-size:11px; color:#64748b;">
                                    {{ \Carbon\Carbon::parse($rem->created_at)->format('d M Y, h:i A') }}
                                    ({{ \Carbon\Carbon::parse($rem->created_at)->diffForHumans() }})
                                </span>
                            </div>
                            <div style="font-size:13px; color:#334155; line-height:1.6; white-space:pre-wrap;">{{ $rem->remark }}</div>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="empty-state">
                    <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
                    <h4>No Remarks Yet</h4>
                    <p>No internal notes have been added for this lead yet. Use the form above to add one.</p>
                </div>
            @endif
        </div>
    </div>

</div>

<!-- JavaScript for Tab Switching and Deep-Linking -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    const tabButtons = document.querySelectorAll('.lead-tab-btn');
    const tabPanes = document.querySelectorAll('.lead-tab-pane');

    function activateTab(targetId) {
        if (!targetId) return;

        // Ensure targetId begins without #
        const cleanId = targetId.replace('#', '');
        const targetPane = document.getElementById(cleanId);

        if (!targetPane) return;

        // Update Tab Buttons
        tabButtons.forEach(btn => {
            if (btn.getAttribute('data-target') === cleanId) {
                btn.classList.add('active');
            } else {
                btn.classList.remove('active');
            }
        });

        // Update Tab Panes
        tabPanes.forEach(pane => {
            if (pane.id === cleanId) {
                pane.classList.add('active');
            } else {
                pane.classList.remove('active');
            }
        });
    }

    // Attach click listeners to tab buttons
    tabButtons.forEach(btn => {
        btn.addEventListener('click', function (e) {
            e.preventDefault();
            const targetId = this.getAttribute('data-target');
            activateTab(targetId);

            // Update URL hash without jumping
            if (history.pushState) {
                history.pushState(null, null, '#' + targetId.replace('tab-', ''));
            } else {
                location.hash = '#' + targetId.replace('tab-', '');
            }
        });
    });

    // Check query param 'tab' or hash on page load
    const urlParams = new URLSearchParams(window.location.search);
    const paramTab = urlParams.get('tab');
    const hashTab = window.location.hash ? window.location.hash.replace('#', '') : null;

    let initialTab = paramTab || hashTab;
    if (initialTab) {
        // Map simplified names (overview, chat, ai-summary, activity, remarks)
        if (!initialTab.startsWith('tab-')) {
            initialTab = 'tab-' + initialTab;
        }
        activateTab(initialTab);
    }
});
</script>
@endsection