@extends('admin-panel.layout')
@section('title', 'Generation #' . ($record->public_id ?? $record->id))

@section('content')
<style>
/* ─── Keyframe Animations ─── */
@keyframes fadeInUp {
    from {
        opacity: 0;
        transform: translateY(14px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}
@keyframes pulseGlow {
    0%, 100% {
        box-shadow: 0 0 0 0 rgba(22, 119, 255, 0.4);
    }
    50% {
        box-shadow: 0 0 0 6px rgba(22, 119, 255, 0);
    }
}
@keyframes pulsePurple {
    0%, 100% {
        box-shadow: 0 0 0 0 rgba(139, 92, 246, 0.45);
    }
    50% {
        box-shadow: 0 0 0 6px rgba(139, 92, 246, 0);
    }
}
@keyframes mildFloat {
    0%, 100% {
        transform: translateY(0);
    }
    50% {
        transform: translateY(-3px);
    }
}

.anim-fade-up {
    animation: fadeInUp 0.5s cubic-bezier(0.16, 1, 0.3, 1) both;
}
.delay-1 { animation-delay: 0.06s; }
.delay-2 { animation-delay: 0.12s; }
.delay-3 { animation-delay: 0.18s; }
.delay-4 { animation-delay: 0.24s; }

/* ─── Header & Breadcrumbs ─── */
.show-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    flex-wrap: wrap;
    gap: 16px;
    margin-bottom: 22px;
}
.breadcrumbs {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 12px;
    font-weight: 600;
    color: var(--muted);
    margin-bottom: 6px;
}
.breadcrumbs a {
    color: var(--muted);
    text-decoration: none;
    transition: color 0.2s ease;
}
.breadcrumbs a:hover {
    color: var(--blue);
}
.header-actions {
    display: flex;
    gap: 10px;
    align-items: center;
    flex-wrap: wrap;
}
.header-btn {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    font-size: 13px;
    font-weight: 700;
    padding: 8px 15px;
    border-radius: 10px;
    transition: all 0.24s cubic-bezier(0.16, 1, 0.3, 1);
    text-decoration: none;
    cursor: pointer;
    border: none;
}
.header-btn:hover {
    transform: translateY(-2px);
}
.header-btn.secondary {
    background: #ffffff;
    color: var(--navy);
    border: 1px solid var(--line);
    box-shadow: 0 2px 6px rgba(15, 23, 42, 0.04);
}
.header-btn.secondary:hover {
    border-color: var(--blue);
    color: var(--blue);
    box-shadow: 0 6px 16px rgba(22, 119, 255, 0.12);
}
.header-btn.danger {
    background: #fee2e2;
    color: #b91c1c;
    border: 1px solid #fecaca;
}
.header-btn.danger:hover {
    background: #dc2626;
    color: #ffffff;
    border-color: #dc2626;
    box-shadow: 0 6px 16px rgba(220, 38, 38, 0.25);
}

/* ─── Animated Cards & Shadows ─── */
.cool-card {
    background: #ffffff;
    border: 1px solid #e3eaf4;
    border-radius: 16px;
    padding: 20px;
    box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.05), 0 2px 6px -1px rgba(15, 23, 42, 0.02);
    transition: transform 0.28s cubic-bezier(0.16, 1, 0.3, 1), 
                box-shadow 0.28s cubic-bezier(0.16, 1, 0.3, 1), 
                border-color 0.28s cubic-bezier(0.16, 1, 0.3, 1);
}
.cool-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 14px 28px -4px rgba(22, 119, 255, 0.09), 0 4px 12px -2px rgba(15, 23, 42, 0.04);
    border-color: #cfe1fa;
}

/* ─── KPI Metric Cards ─── */
.kpis-detail {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 22px;
}
@media (max-width: 900px) {
    .kpis-detail {
        grid-template-columns: 1fr 1fr;
    }
}
@media (max-width: 520px) {
    .kpis-detail {
        grid-template-columns: 1fr;
    }
}
.kpi-card {
    position: relative;
    overflow: hidden;
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 14px;
    padding: 16px 18px;
    box-shadow: 0 3px 14px rgba(15, 23, 42, 0.04);
    transition: all 0.26s cubic-bezier(0.16, 1, 0.3, 1);
}
.kpi-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 24px rgba(15, 23, 42, 0.08);
}
.kpi-card.kpi-blue {
    border-top: 3px solid #3b82f6;
    background: linear-gradient(150deg, #ffffff 0%, #f4f8fe 100%);
}
.kpi-card.kpi-green {
    border-top: 3px solid #10b981;
    background: linear-gradient(150deg, #ffffff 0%, #f0fdf4 100%);
}
.kpi-card.kpi-purple {
    border-top: 3px solid #8b5cf6;
    background: linear-gradient(150deg, #ffffff 0%, #faf5ff 100%);
}
.kpi-card.kpi-amber {
    border-top: 3px solid #f59e0b;
    background: linear-gradient(150deg, #ffffff 0%, #fffbeb 100%);
}
.kpi-card .kpi-label {
    font-size: 12px;
    font-weight: 700;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: 0.5px;
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.kpi-card .kpi-number {
    font-size: 22px;
    font-weight: 850;
    color: var(--navy);
    margin: 8px 0 4px;
    line-height: 1.15;
}
.kpi-card .kpi-subtext {
    font-size: 11px;
    color: var(--muted);
    font-weight: 500;
}

/* ─── Detail Grid ─── */
.detail-grid {
    display: grid;
    grid-template-columns: 1.18fr 0.82fr;
    gap: 22px;
    margin-bottom: 22px;
}
@media (max-width: 1024px) {
    .detail-grid {
        grid-template-columns: 1fr;
    }
}

/* ─── Media Showcase Container ─── */
.media-showcase-wrap {
    position: relative;
    border-radius: 18px;
    overflow: hidden;
    padding: 24px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    min-height: 420px;
    border: 1px solid rgba(255, 255, 255, 0.08);
    transition: all 0.35s cubic-bezier(0.16, 1, 0.3, 1);
}
.media-showcase-image {
    background: radial-gradient(circle at 50% 25%, rgba(30, 58, 138, 0.45) 0%, rgba(14, 116, 144, 0.15) 50%, #080d1a 85%);
    box-shadow: 0 20px 45px -10px rgba(22, 119, 255, 0.28), 0 8px 20px rgba(6, 26, 58, 0.4);
}
.media-showcase-video {
    background: radial-gradient(circle at 50% 25%, rgba(88, 28, 135, 0.5) 0%, rgba(99, 102, 241, 0.18) 50%, #0c0a1f 85%);
    box-shadow: 0 20px 45px -10px rgba(139, 92, 246, 0.32), 0 8px 20px rgba(30, 15, 60, 0.4);
}
.media-showcase-wrap:hover {
    transform: translateY(-2px);
}
.media-showcase-image:hover {
    box-shadow: 0 26px 55px -10px rgba(22, 119, 255, 0.36), 0 10px 25px rgba(6, 26, 58, 0.5);
}
.media-showcase-video:hover {
    box-shadow: 0 26px 55px -10px rgba(139, 92, 246, 0.4), 0 10px 25px rgba(30, 15, 60, 0.5);
}

.media-asset-img {
    max-width: 100%;
    max-height: 520px;
    border-radius: 12px;
    object-fit: contain;
    box-shadow: 0 16px 36px rgba(0, 0, 0, 0.55);
    transition: transform 0.4s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.4s ease;
    display: block;
    cursor: zoom-in;
}
.media-asset-img:hover {
    transform: scale(1.02);
    box-shadow: 0 22px 48px rgba(0, 0, 0, 0.7);
}

.media-asset-video {
    max-width: 100%;
    max-height: 520px;
    border-radius: 12px;
    background: #000000;
    box-shadow: 0 16px 36px rgba(0, 0, 0, 0.6);
    outline: none;
    border: 1px solid rgba(255, 255, 255, 0.12);
    transition: transform 0.3s ease, box-shadow 0.3s ease;
}
.media-asset-video:hover {
    box-shadow: 0 20px 45px rgba(139, 92, 246, 0.3);
}

.media-tags-bar {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
    margin-top: 18px;
    justify-content: center;
    z-index: 2;
}
.media-tag-pill {
    padding: 5px 12px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
    background: rgba(255, 255, 255, 0.1);
    color: #f8fafc;
    letter-spacing: 0.3px;
    backdrop-filter: blur(8px);
    -webkit-backdrop-filter: blur(8px);
    border: 1px solid rgba(255, 255, 255, 0.18);
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
}
.media-tag-pill:hover {
    background: rgba(255, 255, 255, 0.22);
    transform: translateY(-2px);
    box-shadow: 0 4px 10px rgba(255, 255, 255, 0.15);
    color: #ffffff;
}

/* ─── Section Titles ─── */
.section-title {
    font-size: 15px;
    font-weight: 800;
    color: var(--navy);
    margin: 0 0 16px 0;
    display: flex;
    align-items: center;
    gap: 9px;
}
.section-title-icon {
    width: 28px;
    height: 28px;
    border-radius: 8px;
    background: #f0f6ff;
    color: var(--blue);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}

/* ─── Tables with Smooth Hover ─── */
.meta-table {
    width: 100%;
    border-collapse: collapse;
}
.meta-table tr {
    transition: background-color 0.18s ease;
}
.meta-table tr:hover td, 
.meta-table tr:hover th {
    background-color: #f8fbff;
}
.meta-table th {
    width: 36%;
    font-size: 12px;
    color: var(--muted);
    padding: 11px 8px;
    border-bottom: 1px solid #edf2f7;
    font-weight: 600;
    text-transform: none;
    letter-spacing: normal;
    border-radius: 6px 0 0 6px;
}
.meta-table td {
    padding: 11px 8px;
    border-bottom: 1px solid #edf2f7;
    font-size: 13px;
    color: var(--ink);
    border-radius: 0 6px 6px 0;
}
.link-interactive {
    font-weight: 700;
    color: var(--blue);
    display: inline-flex;
    align-items: center;
    gap: 4px;
    transition: all 0.18s ease;
}
.link-interactive:hover {
    color: #0b5ed7;
}
.link-interactive .link-arrow {
    transition: transform 0.2s ease;
}
.link-interactive:hover .link-arrow {
    transform: translateX(3px);
}

/* ─── Prompts Cards ─── */
.prompt-card {
    border-radius: 12px;
    padding: 15px 18px;
    margin-bottom: 14px;
    position: relative;
    border: 1px solid #e2e8f0;
    transition: all 0.24s cubic-bezier(0.16, 1, 0.3, 1);
}
.prompt-card:hover {
    transform: translateX(4px);
    box-shadow: 0 4px 14px rgba(15, 23, 42, 0.05);
}
.prompt-card.primary {
    background: #f8fbff;
    border-left: 4px solid var(--blue);
    border-color: #dbeafe;
}
.prompt-card.original {
    background: #f8fafc;
    border-left: 4px solid #94a3b8;
    border-color: #e2e8f0;
}
.prompt-card.enhanced {
    background: #faf5ff;
    border-left: 4px solid #8b5cf6;
    border-color: #ede9fe;
}
.prompt-card.negative {
    background: #fff5f5;
    border-left: 4px solid #ef4444;
    border-color: #fecaca;
}
.prompt-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 8px;
}
.prompt-title-pill {
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.6px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.prompt-text {
    font-size: 13px;
    line-height: 1.6;
    color: #1e293b;
    word-break: break-word;
    white-space: pre-wrap;
    font-family: inherit;
}
.copy-pill-btn {
    background: #ffffff;
    border: 1px solid #cbd5e1;
    border-radius: 7px;
    padding: 4px 10px;
    font-size: 11px;
    font-weight: 700;
    color: #475569;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
}
.copy-pill-btn:hover {
    background: var(--blue);
    color: #ffffff;
    border-color: var(--blue);
    transform: translateY(-1px);
    box-shadow: 0 3px 8px rgba(22, 119, 255, 0.25);
}

/* ─── Schedule & Timings Timeline ─── */
.timing-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
    gap: 12px;
    margin-top: 8px;
}
.timing-tile {
    background: #f8fafc;
    border: 1px solid #edf2f7;
    border-radius: 12px;
    padding: 13px 15px;
    transition: all 0.22s cubic-bezier(0.16, 1, 0.3, 1);
}
.timing-tile:hover {
    background: #f1f7ff;
    border-color: #dbeafe;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(22, 119, 255, 0.08);
}
.timing-tile .tile-label {
    font-size: 10px;
    font-weight: 700;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 5px;
    display: flex;
    align-items: center;
    gap: 5px;
}
.timing-tile .tile-val {
    font-size: 13px;
    font-weight: 800;
    color: var(--navy);
}

/* ─── JSON Inspectors ─── */
.json-box-wrap {
    background: #090e17;
    border-radius: 12px;
    border: 1px solid rgba(255, 255, 255, 0.08);
    overflow: hidden;
    box-shadow: inset 0 2px 6px rgba(0, 0, 0, 0.3);
    transition: border-color 0.2s ease;
}
.json-box-wrap:hover {
    border-color: rgba(56, 189, 248, 0.3);
}
.json-box-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 10px 14px;
    background: #0f172a;
    border-bottom: 1px solid rgba(255, 255, 255, 0.06);
    font-size: 11px;
    font-weight: 700;
    color: #94a3b8;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.json-viewer {
    color: #e2e8f0;
    padding: 14px 16px;
    font-family: Consolas, Monaco, monospace;
    font-size: 12px;
    line-height: 1.5;
    max-height: 280px;
    overflow-y: auto;
    white-space: pre-wrap;
    word-break: break-all;
    margin: 0;
}

/* ─── Pulsing Status Dots ─── */
.pulse-indicator-circle {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    display: inline-block;
}
.pulse-indicator-circle.active {
    background-color: #10b981;
    animation: pulseGlow 2s infinite cubic-bezier(0.45, 0, 0.55, 1);
}
.pulse-indicator-circle.purple {
    background-color: #8b5cf6;
    animation: pulsePurple 2s infinite cubic-bezier(0.45, 0, 0.55, 1);
}
</style>

<!-- Header & Breadcrumbs -->
<div class="show-header anim-fade-up">
    <div>
        <div class="breadcrumbs">
            <a href="{{ route('platform-admin.dashboard') }}">Dashboard</a>
            <span>/</span>
            <a href="{{ route('platform-admin.ai-requests.index', ['tab' => $record->media_kind]) }}">AI Requests</a>
            <span>/</span>
            <span style="color:var(--blue);">{{ $record->public_id ?? $record->id }}</span>
        </div>
        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
            <h1 class="title" style="margin:0;">Generation Details</h1>
            <span class="badge" style="{{ $record->media_kind === 'video' ? 'background:#f3e8ff; color:#7c3aed; border:1px solid #ddd6fe;' : 'background:#e0f2fe; color:#0369a1; border:1px solid #bae6fd;' }}">
                <span class="pulse-indicator-circle {{ $record->media_kind === 'video' ? 'purple' : 'active' }}"></span>
                {{ strtoupper($record->media_kind) }} GENERATION
            </span>
            <span class="badge {{ $record->status === 'completed' ? 'active' : ($record->status === 'failed' ? 'failed' : '') }}">
                {{ ucfirst($record->status) }}
            </span>
            <span class="badge" style="background:#f1f5f9; color:#475569; border:1px solid #e2e8f0;">
                {{ $record->generation_type }}
            </span>
        </div>
        <div class="subtitle">Public ID: <b>{{ $record->public_id ?? $record->id }}</b> &bull; Created {{ \Carbon\Carbon::parse($record->created_at)->format('d M Y, h:i:s A') }} ({{ \Carbon\Carbon::parse($record->created_at)->diffForHumans() }})</div>
    </div>

    <!-- Action Buttons with Hover Effects & Icons -->
    <div class="header-actions">
        @if(!empty($record->media_url))
            <a href="{{ $record->media_url }}" target="_blank" class="header-btn secondary" download title="Download raw asset">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                Open Media File
            </a>
        @endif
        <a href="{{ route('platform-admin.ai-requests.index', ['tab' => $record->media_kind]) }}" class="header-btn secondary">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
            Back to Listing
        </a>
        <form method="POST" 
              action="{{ route('platform-admin.ai-requests.destroy', $record->public_id ?? $record->id) }}" 
              onsubmit="return confirm('Are you sure you want to permanently delete this AI generation record? This cannot be undone.');" 
              style="display:inline; margin:0;">
            @csrf
            @method('DELETE')
            <button type="submit" class="header-btn danger" title="Delete record">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
                Delete Record
            </button>
        </form>
    </div>
</div>

<!-- Failed Diagnostics Banner (if failed) -->
@if($record->status === 'failed' || !empty($record->error_code) || !empty($record->error_message))
<div class="error anim-fade-up" style="border-radius:14px; padding:16px 20px; margin-bottom:20px; border-left:4px solid #dc2626; box-shadow: 0 6px 18px rgba(220, 38, 38, 0.08);">
    <div style="font-weight:800; font-size:14px; margin-bottom:4px; display:flex; align-items:center; gap:8px;">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
        Generation Task Failed
    </div>
    <div style="font-size:13px;">
        <b>Error Code:</b> <code>{{ $record->error_code ?: 'PROVIDER_EXECUTION_ERROR' }}</code>
        @if(!empty($record->error_message))
            <br><b>Message:</b> {{ $record->error_message }}
        @endif
    </div>
</div>
@endif

<!-- Top KPI Summary Cards with Soft Shimmer & Gradients -->
<div class="kpis-detail anim-fade-up delay-1">
    <div class="kpi-card kpi-blue">
        <div class="kpi-label">
            <span>Generation Mode</span>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#3b82f6" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><polyline points="21 15 16 10 5 21"></polyline></svg>
        </div>
        <div class="kpi-number" style="color:#1d4ed8; font-size:19px;">{{ $record->generation_mode }}</div>
        <div class="kpi-subtext">Preset Style: <b>{{ $record->style }}</b></div>
    </div>

    <div class="kpi-card kpi-green">
        <div class="kpi-label">
            <span>Credits Charged</span>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="2"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>
        </div>
        <div class="kpi-number" style="color:#047857;">{{ number_format($record->credits_charged) }}</div>
        <div class="kpi-subtext">Units deducted from tenant wallet</div>
    </div>

    <div class="kpi-card kpi-purple">
        <div class="kpi-label">
            <span>AI Provider & Model</span>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#8b5cf6" stroke-width="2"><path d="M12 2a10 10 0 1 0 10 10A10 10 0 0 0 12 2zm0 18a8 8 0 1 1 8-8 8 8 0 0 1-8 8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
        </div>
        <div class="kpi-number" style="color:#6d28d9; font-size:18px;">{{ $record->provider_name ?? 'AI Engine' }}</div>
        <div class="kpi-subtext">Model: <b>{{ $record->model_name ?? 'Default Model' }}</b></div>
    </div>

    <div class="kpi-card kpi-amber">
        <div class="kpi-label">
            <span>Provider Cost & Tokens</span>
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="#f59e0b" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 14 14"></polyline></svg>
        </div>
        <div class="kpi-number" style="color:#b45309; font-size:19px;">{{ $record->currency }} {{ number_format($record->provider_cost_minor / 100, 4) }}</div>
        <div class="kpi-subtext">Total Tokens: <b>{{ number_format(($record->input_tokens ?? 0) + ($record->output_tokens ?? 0)) }}</b></div>
    </div>
</div>

<!-- Main Split: Media Player on Left, Generated by Whom on Right -->
<div class="detail-grid anim-fade-up delay-2">
    <!-- Left Column: Visual Media Showcase & Engine Specs -->
    <div>
        <!-- Showcase Container with Mild Ambient Glow -->
        <div class="media-showcase-wrap {{ $record->media_kind === 'video' ? 'media-showcase-video' : 'media-showcase-image' }}">
            @if(!empty($record->media_url))
                @if($record->media_kind === 'video')
                    <video class="media-asset-video" controls autoplay loop playsinline poster="{{ $record->thumb_url }}">
                        <source src="{{ $record->media_url }}" type="video/mp4">
                        Your browser does not support HTML5 video preview.
                    </video>
                @else
                    <a href="{{ $record->media_url }}" target="_blank" title="Click to open original image in full resolution">
                        <img class="media-asset-img" src="{{ $record->media_url }}" alt="AI Generated Asset">
                    </a>
                @endif
                
                <!-- Frosted Glass Tag Pills with Hover Elevation -->
                <div class="media-tags-bar">
                    <span class="media-tag-pill">Aspect Ratio: <b>{{ $record->aspect_ratio }}</b></span>
                    <span class="media-tag-pill">Resolution: <b>{{ $record->resolution }}</b></span>
                    @if(!empty($record->duration_seconds))
                        <span class="media-tag-pill">Duration: <b>{{ $record->duration_seconds }}s</b></span>
                    @endif
                    @if($record->generate_audio !== null)
                        <span class="media-tag-pill">Audio: <b>{{ $record->generate_audio ? 'Enabled' : 'Disabled' }}</b></span>
                    @endif
                    <span class="media-tag-pill">Style: <b>{{ $record->style }}</b></span>
                </div>
            @else
                <div style="text-align:center; color:#94a3b8; padding:50px 20px;">
                    <svg width="58" height="58" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="margin:0 auto 14px; display:block; opacity:0.8;">
                        <rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
                        <circle cx="8.5" cy="8.5" r="1.5"></circle>
                        <polyline points="21 15 16 10 5 21"></polyline>
                    </svg>
                    <h3 style="margin:0 0 6px 0; color:#f1f5f9; font-size:16px; font-weight:700;">Media file not yet ready or stored remotely</h3>
                    <p style="margin:0; font-size:13px; color:#64748b;">
                        Current generation status: <span class="badge {{ $record->status }}">{{ $record->status }}</span>
                    </p>
                </div>
            @endif
        </div>

        <!-- Engine & Technical Specifications Card -->
        <div class="cool-card" style="margin-top:18px;">
            <h3 class="section-title">
                <span class="section-title-icon">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"></circle><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"></path></svg>
                </span>
                Generation & Engine Specifications
            </h3>
            <table class="meta-table">
                <tr>
                    <th>Generation Type:</th>
                    <td><b>{{ $record->generation_type }}</b></td>
                </tr>
                <tr>
                    <th>Selected Style:</th>
                    <td><span class="badge" style="background:#e0f2fe; color:#0369a1; border:1px solid #bae6fd;">{{ $record->style }}</span></td>
                </tr>
                <tr>
                    <th>Aspect Ratio:</th>
                    <td><b>{{ $record->aspect_ratio }}</b></td>
                </tr>
                <tr>
                    <th>Target Resolution:</th>
                    <td><b>{{ $record->resolution }}</b></td>
                </tr>
                @if($record->media_kind === 'video')
                <tr>
                    <th>Duration:</th>
                    <td><b>{{ $record->duration_seconds ?? 5 }} Seconds</b></td>
                </tr>
                <tr>
                    <th>Audio Synthesis:</th>
                    <td><b>{{ $record->generate_audio ? 'Enabled' : 'Disabled' }}</b></td>
                </tr>
                @endif
                <tr>
                    <th>Confidence Score:</th>
                    <td>{{ $record->confidence_score !== null ? number_format($record->confidence_score * 100, 1) . '%' : 'N/A' }}</td>
                </tr>
                <tr>
                    <th>Asset File Path:</th>
                    <td>
                        @if(!empty($record->asset_file_path))
                            <code style="font-size:11px; background:#f1f5f9; padding:3px 7px; border-radius:5px; border:1px solid #e2e8f0; word-break:break-all;">{{ $record->asset_file_path }}</code>
                        @else
                            <span style="color:var(--muted); font-style:italic;">External CDN Hosted</span>
                        @endif
                    </td>
                </tr>
                <tr>
                    <th>Prompt Hash:</th>
                    <td><code style="font-size:11px; color:#64748b;">{{ $record->prompt_hash ?: 'N/A' }}</code></td>
                </tr>
            </table>
        </div>
    </div>

    <!-- Right Column: Generated by Whom & Timings -->
    <div>
        <!-- Generated By Whom Card -->
        <div class="cool-card" style="margin-bottom:18px;">
            <h3 class="section-title">
                <span class="section-title-icon" style="background:#faf5ff; color:#8b5cf6;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                </span>
                Generated By Whom? (Actor & Tenancy)
            </h3>
            <table class="meta-table">
                <tr>
                    <th>Triggered User:</th>
                    <td>
                        @if(!empty($record->user_public_id))
                            <a href="{{ route('platform-admin.users.show', $record->user_public_id) }}" class="link-interactive">
                                {{ $record->user_name ?? 'User Account' }}
                                <span class="link-arrow">&rarr;</span>
                            </a>
                            <div style="font-size:11px; color:var(--muted); margin-top:2px;">
                                {{ $record->user_email }} 
                                @if(!empty($record->user_mobile)) &bull; {{ $record->user_mobile }} @endif
                            </div>
                            @if(!empty($record->platform_role))
                                <span class="badge" style="font-size:10px; margin-top:4px; background:#f3e8ff; color:#7c3aed; border:1px solid #ddd6fe;">
                                    {{ $record->platform_role }}
                                </span>
                            @endif
                        @elseif(!empty($record->user_name))
                            <b>{{ $record->user_name }}</b>
                            <div style="font-size:11px; color:var(--muted);">{{ $record->user_email }}</div>
                        @else
                            <span style="color:var(--muted); font-style:italic;">Automated Platform Service</span>
                        @endif
                    </td>
                </tr>
                <tr>
                    <th>Business / Tenant:</th>
                    <td>
                        @if(!empty($record->business_public_id))
                            <a href="{{ route('platform-admin.businesses.show', $record->business_public_id) }}" class="link-interactive">
                                {{ $record->business_name ?? 'Tenant' }}
                                <span class="link-arrow">&rarr;</span>
                            </a>
                            <div style="font-size:11px; color:var(--muted); margin-top:2px;">
                                ID: <code>{{ $record->business_public_id }}</code>
                                @if(!empty($record->business_email)) &bull; {{ $record->business_email }} @endif
                            </div>
                        @else
                            <b>{{ $record->business_name ?? 'Business #'.$record->business_id }}</b>
                        @endif
                    </td>
                </tr>
                <tr>
                    <th>Branch / Location:</th>
                    <td>
                        @if(!empty($record->branch_public_id))
                            <a href="{{ route('platform-admin.branches.show', $record->branch_public_id) }}" class="link-interactive">
                                {{ $record->branch_name }}
                                <span class="link-arrow">&rarr;</span>
                            </a>
                            <div style="font-size:11px; color:var(--muted); margin-top:2px;">
                                Code: {{ $record->branch_code ?? 'N/A' }} &bull; ID: <code>{{ $record->branch_public_id }}</code>
                            </div>
                        @elseif(!empty($record->branch_name))
                            <b>{{ $record->branch_name }}</b>
                        @else
                            <span style="color:var(--muted); font-style:italic;">Main Branch (All)</span>
                        @endif
                    </td>
                </tr>
                <tr>
                    <th>Associated Lead:</th>
                    <td>
                        @if(!empty($record->lead_first_name) || !empty($record->lead_phone))
                            <b>{{ trim(($record->lead_first_name ?? '') . ' ' . ($record->lead_last_name ?? '')) ?: 'Lead Record' }}</b>
                            <div style="font-size:11px; color:var(--muted); margin-top:2px;">
                                @if(!empty($record->lead_phone)) Phone: {{ $record->lead_phone }} @endif
                                @if(!empty($record->lead_email)) &bull; Email: {{ $record->lead_email }} @endif
                            </div>
                        @else
                            <span style="color:var(--muted); font-style:italic;">None (Direct Tenant Generation)</span>
                        @endif
                    </td>
                </tr>
                <tr>
                    <th>Conversation Session:</th>
                    <td>
                        @if(!empty($record->conversation_id))
                            <span class="badge" style="background:#f1f5f9; color:#334155; font-weight:700; border:1px solid #e2e8f0;">
                                Session #{{ $record->conversation_id }}
                            </span>
                        @else
                            <span style="color:var(--muted); font-style:italic;">Direct Generation</span>
                        @endif
                    </td>
                </tr>
            </table>
        </div>

        <!-- Schedule & Timings Card -->
        <div class="cool-card">
            <h3 class="section-title">
                <span class="section-title-icon" style="background:#ecfdf5; color:#059669;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                </span>
                Schedule & Timings
            </h3>
            <div class="timing-grid">
                <div class="timing-tile">
                    <div class="tile-label">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 14 14"></polyline></svg>
                        Created At
                    </div>
                    <div class="tile-val">{{ \Carbon\Carbon::parse($record->created_at)->format('d M Y, h:i:s A') }}</div>
                </div>

                <div class="timing-tile">
                    <div class="tile-label">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"></polyline></svg>
                        Finished At
                    </div>
                    <div class="tile-val">{{ \Carbon\Carbon::parse($record->updated_at)->format('d M Y, h:i:s A') }}</div>
                </div>

                <div class="timing-tile">
                    <div class="tile-label">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>
                        Latency
                    </div>
                    <div class="tile-val" style="color:var(--blue);">
                        @if(!empty($record->latency_ms))
                            {{ number_format($record->latency_ms) }} ms <span style="font-size:11px; font-weight:500; color:var(--muted);">({{ round($record->latency_ms / 1000, 2) }}s)</span>
                        @elseif(!empty($audit->duration_ms))
                            {{ number_format($audit->duration_ms) }} ms
                        @else
                            &le; 1.2s
                        @endif
                    </div>
                </div>

                @if($scheduledJob)
                <div class="timing-tile">
                    <div class="tile-label">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                        Scheduled For
                    </div>
                    <div class="tile-val">{{ \Carbon\Carbon::parse($scheduledJob->scheduled_at)->format('d M Y, h:i A') }}</div>
                </div>

                <div class="timing-tile">
                    <div class="tile-label">Job Status</div>
                    <div class="tile-val"><span class="badge {{ $scheduledJob->status }}">{{ ucfirst($scheduledJob->status) }}</span></div>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Prompts & Instructions Section -->
<div class="cool-card anim-fade-up delay-3" style="margin-bottom:22px;">
    <h3 class="section-title">
        <span class="section-title-icon" style="background:#eff6ff; color:var(--blue);">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
        </span>
        Prompts & Generation Instructions
    </h3>

    <!-- Primary Prompt Card -->
    <div class="prompt-card primary">
        <div class="prompt-header">
            <span class="prompt-title-pill" style="color:var(--blue);">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><polygon points="10 8 16 12 10 16 10 8"></polygon></svg>
                Primary AI Generation Prompt
            </span>
            <button type="button" class="copy-pill-btn" onclick="copyToClipboard('promptPrimaryText', this)">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
                <span>Copy</span>
            </button>
        </div>
        <div class="prompt-text" id="promptPrimaryText">{{ $record->prompt ?? 'No prompt recorded.' }}</div>
    </div>

    @if(!empty($record->original_prompt) && $record->original_prompt !== $record->prompt)
    <!-- Original User Prompt Card -->
    <div class="prompt-card original">
        <div class="prompt-header">
            <span class="prompt-title-pill" style="color:#64748b;">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                Original User Input (Pre-Enhancement)
            </span>
            <button type="button" class="copy-pill-btn" onclick="copyToClipboard('promptOriginalText', this)">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
                <span>Copy</span>
            </button>
        </div>
        <div class="prompt-text" id="promptOriginalText">{{ $record->original_prompt }}</div>
    </div>
    @endif

    @if(!empty($record->enhanced_prompt) && $record->enhanced_prompt !== $record->prompt)
    <!-- AI Enhanced Prompt Card -->
    <div class="prompt-card enhanced">
        <div class="prompt-header">
            <span class="prompt-title-pill" style="color:#7c3aed;">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                AI Enhanced Prompt (Synthesized by Prompt Assist)
            </span>
            <button type="button" class="copy-pill-btn" onclick="copyToClipboard('promptEnhancedText', this)">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
                <span>Copy</span>
            </button>
        </div>
        <div class="prompt-text" id="promptEnhancedText">{{ $record->enhanced_prompt }}</div>
    </div>
    @endif

    @if(!empty($record->negative_prompt))
    <!-- Negative Prompt Card -->
    <div class="prompt-card negative">
        <div class="prompt-header">
            <span class="prompt-title-pill" style="color:#dc2626;">
                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"></circle><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"></line></svg>
                Negative Prompt (Excluded Elements)
            </span>
            <button type="button" class="copy-pill-btn" onclick="copyToClipboard('promptNegativeText', this)">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
                <span>Copy</span>
            </button>
        </div>
        <div class="prompt-text" id="promptNegativeText" style="color:#991b1b;">{{ $record->negative_prompt }}</div>
    </div>
    @endif
</div>

<!-- Raw API Metadata & Inspector -->
<div class="cool-card anim-fade-up delay-4" style="margin-bottom:22px;">
    <h3 class="section-title">
        <span class="section-title-icon" style="background:#f1f5f9; color:#475569;">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="16 18 22 12 16 6"></polyline><polyline points="8 6 2 12 8 18"></polyline></svg>
        </span>
        Raw API Metadata & Request / Response Inspector
    </h3>

    <div style="display:grid; grid-template-columns: 1fr 1fr; gap:16px;">
        <div class="json-box-wrap">
            <div class="json-box-header">
                <span>Request Payload Metadata</span>
                <button type="button" class="copy-pill-btn" style="padding:2px 8px; font-size:10px; background:#1e293b; color:#cbd5e1; border-color:#334155;" onclick="copyToClipboard('jsonRequestPayload', this)">Copy JSON</button>
            </div>
            <pre class="json-viewer" id="jsonRequestPayload">{{ !empty($record->req_meta) ? json_encode($record->req_meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : 'No request metadata logged.' }}</pre>
        </div>

        <div class="json-box-wrap">
            <div class="json-box-header">
                <span>Response Payload Metadata</span>
                <button type="button" class="copy-pill-btn" style="padding:2px 8px; font-size:10px; background:#1e293b; color:#cbd5e1; border-color:#334155;" onclick="copyToClipboard('jsonResponsePayload', this)">Copy JSON</button>
            </div>
            <pre class="json-viewer" id="jsonResponsePayload">{{ !empty($record->res_meta) ? json_encode($record->res_meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : 'No response metadata logged.' }}</pre>
        </div>
    </div>

    @if($audit)
    <div class="json-box-wrap" style="margin-top:16px;">
        <div class="json-box-header">
            <span>Audit Execution Record</span>
            <button type="button" class="copy-pill-btn" style="padding:2px 8px; font-size:10px; background:#1e293b; color:#cbd5e1; border-color:#334155;" onclick="copyToClipboard('jsonAuditRecord', this)">Copy JSON</button>
        </div>
        <pre class="json-viewer" id="jsonAuditRecord">{{ json_encode($audit, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) }}</pre>
    </div>
    @endif
</div>

<script>
function copyToClipboard(elementId, btn) {
    const el = document.getElementById(elementId);
    if (!el) return;
    const text = el.innerText || el.textContent;
    navigator.clipboard.writeText(text).then(() => {
        const span = btn.querySelector('span');
        const originalText = span ? span.innerText : btn.innerText;
        if (span) {
            span.innerText = 'Copied!';
        } else {
            btn.innerText = 'Copied!';
        }
        btn.style.borderColor = '#10b981';
        btn.style.background = '#10b981';
        btn.style.color = '#ffffff';
        setTimeout(() => {
            if (span) {
                span.innerText = originalText;
            } else {
                btn.innerText = originalText;
            }
            btn.style.borderColor = '';
            btn.style.background = '';
            btn.style.color = '';
        }, 1800);
    });
}
</script>
@endsection
