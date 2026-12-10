@extends('admin-panel.layout')
@section('title', 'Brand Identity Kits')

@section('content')
<style>
:root {
    --bk-navy: #082b54;
    --bk-blue: #1677ff;
    --bk-purple: #7c3aed;
    --bk-emerald: #059669;
    --bk-amber: #d97706;
}

.hub-header {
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
    transition: color 0.15s;
}
.breadcrumbs a:hover {
    color: var(--blue);
}

/* KPI Cards Grid */
.kpi-bk-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
    gap: 14px;
    margin-bottom: 22px;
}

.kpi-bk-card {
    position: relative;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 18px 20px;
    border-radius: 16px;
    background: #ffffff;
    box-shadow: 0 4px 18px rgba(6, 26, 58, 0.04);
    text-decoration: none;
    transition: all 0.28s cubic-bezier(0.4, 0, 0.2, 1);
    border: 1px solid #edf2f7;
}
.kpi-bk-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 12px 28px rgba(22, 119, 255, 0.12);
}

.kpi-bk-card .card-head {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 12px;
}
.kpi-bk-card .card-head span {
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.6px;
    color: #64748b;
}
.kpi-bk-card .card-icon {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
}
.kpi-bk-card .card-number {
    font-size: 26px;
    font-weight: 900;
    color: var(--navy);
    line-height: 1;
    margin-bottom: 4px;
}
.kpi-bk-card .card-subtext {
    font-size: 11px;
    color: #64748b;
    font-weight: 500;
}

/* Filter Card */
.filter-card {
    background: #ffffff;
    border-radius: 16px;
    padding: 16px 20px;
    margin-bottom: 22px;
    box-shadow: 0 2px 12px rgba(0, 0, 0, 0.03);
    border: 1px solid #edf2f7;
}

/* Data Table Card */
.cool-table-card {
    background: #ffffff;
    border-radius: 16px;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04);
    overflow: hidden;
    border: 1px solid #edf2f7;
    margin-bottom: 30px;
}
.table-wrap {
    overflow-x: auto;
}
table {
    width: 100%;
    border-collapse: collapse;
    font-size: 13px;
    text-align: left;
}
table th {
    background: #f8fafc;
    padding: 12px 16px;
    font-size: 11px;
    font-weight: 800;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    border-bottom: 1px solid #edf2f7;
    white-space: nowrap;
}
table td {
    padding: 14px 16px;
    border-bottom: 1px solid #f1f5f9;
    color: #334155;
    vertical-align: middle;
}
table tr:last-child td {
    border-bottom: none;
}
table tr:hover td {
    background: #fbfcfe;
}

/* Logo Preview Thumbnail with Clickable Effect */
.logo-thumb-wrapper {
    position: relative;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 36px;
    height: 36px;
    border-radius: 8px;
    overflow: hidden;
    cursor: pointer;
    border: 1.5px solid #cbd5e1;
    background: #ffffff;
    transition: all 0.22s cubic-bezier(0.4, 0, 0.2, 1);
    flex-shrink: 0;
}
.logo-thumb-wrapper:hover {
    transform: scale(1.18);
    box-shadow: 0 6px 16px rgba(22, 119, 255, 0.38);
    border-color: #1677ff;
}
.logo-thumb-wrapper img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}
.logo-thumb-overlay {
    position: absolute;
    inset: 0;
    background: rgba(8, 43, 84, 0.65);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #ffffff;
    opacity: 0;
    transition: opacity 0.2s ease;
}
.logo-thumb-wrapper:hover .logo-thumb-overlay {
    opacity: 1;
}

.logo-placeholder-wrapper {
    width: 36px;
    height: 36px;
    border-radius: 8px;
    background: #f1f5f9;
    color: #94a3b8;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px dashed #cbd5e1;
    flex-shrink: 0;
}

.color-dot-stack {
    display: flex;
    align-items: center;
    gap: 6px;
}
.color-swatch-bubble {
    width: 22px;
    height: 22px;
    border-radius: 50%;
    border: 2px solid #ffffff;
    box-shadow: 0 0 0 1px rgba(0,0,0,0.12);
    display: inline-block;
    flex-shrink: 0;
    transition: transform 0.15s;
    cursor: pointer;
}
.color-swatch-bubble:hover {
    transform: scale(1.25);
}

.default-badge {
    display: inline-flex;
    align-items: center;
    font-size: 10px;
    background: #eff6ff;
    color: #1d4ed8;
    padding: 2px 7px;
    border-radius: 6px;
    font-weight: 800;
    letter-spacing: 0.4px;
}

/* Action Buttons */
.action-btn-group {
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.action-btn-view {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 6px 12px;
    font-size: 12px;
    font-weight: 700;
    color: #059669;
    background: #ecfdf5;
    border: 1px solid #a7f3d0;
    border-radius: 8px;
    cursor: pointer;
    text-decoration: none;
    transition: all 0.15s;
}
.action-btn-view:hover {
    background: #d1fae5;
    color: #047857;
    border-color: #6ee7b7;
}

.action-btn-edit {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 6px 12px;
    font-size: 12px;
    font-weight: 700;
    color: #1677ff;
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    border-radius: 8px;
    text-decoration: none;
    transition: all 0.15s;
}
.action-btn-edit:hover {
    background: #dbeafe;
    color: #1d4ed8;
}

.action-btn-delete {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 32px;
    height: 32px;
    border-radius: 8px;
    background: #fff1f2;
    color: #e11d48;
    border: 1px solid #fecdd3;
    cursor: pointer;
    transition: all 0.15s;
}
.action-btn-delete:hover {
    background: #ffe4e6;
    color: #be123c;
}

.alert-success-box {
    background: #f0fdf4;
    border: 1px solid #bbf7d0;
    color: #166534;
    padding: 12px 18px;
    border-radius: 12px;
    margin-bottom: 20px;
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 13px;
    font-weight: 600;
}

/* Modals Common Styles */
.modal-overlay {
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.72);
    backdrop-filter: blur(6px);
    display: none;
    align-items: center;
    justify-content: center;
    z-index: 99999;
    padding: 20px;
    animation: fadeInOverlay 0.2s ease;
}
.modal-overlay.active {
    display: flex;
}
@keyframes fadeInOverlay {
    from { opacity: 0; }
    to { opacity: 1; }
}

/* Media Preview Modal (Exact pattern from AI Requests & Brand Ambassador modules) */
.media-thumbnail-btn {
    position: relative;
    width: 44px;
    height: 44px;
    border-radius: 8px;
    overflow: hidden;
    background: #ffffff;
    border: 1.5px solid #e2e8f0;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    padding: 0;
    transition: transform 0.2s ease, box-shadow 0.2s ease, border-color 0.2s ease;
    flex-shrink: 0;
}
.media-thumbnail-btn:hover {
    transform: scale(1.08);
    border-color: var(--blue);
    box-shadow: 0 4px 12px rgba(22, 119, 255, 0.25);
}
.media-thumbnail-btn img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.video-play-overlay {
    position: absolute;
    inset: 0;
    background: rgba(15, 23, 42, 0.45);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #ffffff;
    transition: background 0.2s ease;
}
.media-thumbnail-btn:hover .video-play-overlay {
    background: rgba(22, 119, 255, 0.7);
}
.media-placeholder-icon {
    color: #94a3b8;
    display: flex;
    align-items: center;
    justify-content: center;
}

/* Modal Styling */
.ai-modal-backdrop {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.75);
    backdrop-filter: blur(5px);
    z-index: 99999;
    align-items: center;
    justify-content: center;
    padding: 20px;
    opacity: 0;
    transition: opacity 0.25s ease;
}
.ai-modal-backdrop.open {
    display: flex;
    opacity: 1;
}
.ai-modal-dialog {
    background: #ffffff;
    border-radius: 16px;
    max-width: 820px;
    width: 100%;
    max-height: 90vh;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.4);
    transform: scale(0.96);
    transition: transform 0.25s ease;
}
.ai-modal-backdrop.open .ai-modal-dialog {
    transform: scale(1);
}
.ai-modal-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 16px 22px;
    border-bottom: 1px solid var(--line, #edf2f7);
    background: #fafcff;
}
.ai-modal-title {
    font-size: 16px;
    font-weight: 800;
    color: var(--navy);
    display: flex;
    align-items: center;
    gap: 8px;
}
.ai-modal-close {
    background: #f1f5f9;
    border: none;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    font-size: 20px;
    line-height: 1;
    color: #64748b;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.15s ease;
}
.ai-modal-close:hover {
    background: #fee2e2;
    color: #b91c1c;
}
.ai-modal-body {
    padding: 20px;
    overflow-y: auto;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    background: #090e17;
    min-height: 320px;
}
.ai-modal-media-wrap {
    width: 100%;
    display: flex;
    justify-content: center;
    align-items: center;
}
.ai-modal-media-wrap img {
    max-width: 100%;
    max-height: 60vh;
    border-radius: 8px;
    object-fit: contain;
    box-shadow: 0 8px 30px rgba(0,0,0,0.5);
    background: #ffffff;
    padding: 6px;
}
.ai-modal-media-wrap video {
    max-width: 100%;
    max-height: 60vh;
    border-radius: 8px;
    background: #000;
    box-shadow: 0 8px 30px rgba(0,0,0,0.5);
}
.ai-modal-footer {
    padding: 14px 22px;
    border-top: 1px solid var(--line, #edf2f7);
    background: #ffffff;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
}

/* Details Modal Card */
.details-modal-card {
    background: #ffffff;
    border-radius: 20px;
    max-width: 680px;
    width: 100%;
    max-height: 90vh;
    display: flex;
    flex-direction: column;
    overflow: hidden;
    box-shadow: 0 25px 50px -12px rgba(15, 23, 42, 0.35);
    border: 1px solid #e2e8f0;
    animation: scaleModal 0.22s cubic-bezier(0.16, 1, 0.3, 1);
}
@keyframes scaleModal {
    from { opacity: 0; transform: scale(0.95); }
    to { opacity: 1; transform: scale(1); }
}

.details-modal-banner {
    height: 100px;
    background: linear-gradient(135deg, #082b54 0%, #08a873 100%);
    position: relative;
    padding: 16px 20px;
    display: flex;
    align-items: flex-end;
}
.details-modal-close-btn {
    position: absolute;
    top: 14px;
    right: 14px;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: rgba(0, 0, 0, 0.35);
    color: #ffffff;
    border: none;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: background 0.15s;
    backdrop-filter: blur(4px);
}
.details-modal-close-btn:hover {
    background: rgba(0, 0, 0, 0.6);
}

.details-modal-logo {
    width: 64px;
    height: 64px;
    border-radius: 14px;
    background: #ffffff;
    border: 3px solid #ffffff;
    box-shadow: 0 6px 16px rgba(0, 0, 0, 0.15);
    position: absolute;
    bottom: -28px;
    left: 24px;
    overflow: hidden;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: transform 0.2s;
}
.details-modal-logo:hover {
    transform: scale(1.08);
}
.details-modal-logo img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.details-modal-body {
    padding: 38px 24px 20px;
    overflow-y: auto;
}

.modal-section-title {
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.6px;
    color: #64748b;
    margin-bottom: 8px;
    display: flex;
    align-items: center;
    gap: 6px;
}

.palette-cards-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(170px, 1fr));
    gap: 10px;
    margin-bottom: 20px;
}
.palette-card-item {
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 10px 12px;
    display: flex;
    align-items: center;
    gap: 10px;
    background: #ffffff;
    transition: border-color 0.15s;
}
.palette-card-item:hover {
    border-color: #93c5fd;
}
.palette-card-swatch {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.1);
    flex-shrink: 0;
}

.copy-hex-btn {
    margin-left: auto;
    background: none;
    border: 1px solid #e2e8f0;
    border-radius: 6px;
    padding: 3px 6px;
    font-size: 10px;
    color: #64748b;
    cursor: pointer;
    font-weight: 600;
    transition: all 0.15s;
}
.copy-hex-btn:hover {
    background: #eff6ff;
    color: #1677ff;
    border-color: #bfdbfe;
}

.details-modal-footer {
    padding: 14px 24px;
    border-top: 1px solid #edf1f7;
    background: #f8fafc;
    display: flex;
    align-items: center;
    justify-content: flex-end;
    gap: 10px;
}
</style>

<div class="hub-header">
    <div>
        <div class="breadcrumbs">
            <a href="{{ route('platform-admin.dashboard') }}">Dashboard</a>
            <span>/</span>
            <span style="color:var(--ink);">Brand Identity Kits</span>
        </div>
        <h1 style="margin:0; font-size:24px; font-weight:900; color:var(--navy); letter-spacing:-0.4px;">
            Brand Identity Kits
        </h1>
        <div style="font-size:13px; color:var(--muted); margin-top:4px;">
            Manage centralized brand identities, color swatches, typography guidelines, and voice rules per tenant business.
        </div>
    </div>
    <div>
        <a href="{{ route('platform-admin.brand-kits.create') }}" class="btn" style="display:inline-flex; align-items:center; gap:8px; padding:10px 18px; font-weight:700; border-radius:10px; box-shadow: 0 4px 14px rgba(22, 119, 255, 0.25); text-decoration:none;">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Add New Brand Kit
        </a>
    </div>
</div>

@if(session('success'))
    <div class="alert-success-box">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
        <span>{{ session('success') }}</span>
    </div>
@endif

<!-- KPI Statistics Cards -->
<div class="kpi-bk-grid">
    <div class="kpi-bk-card">
        <div class="card-head">
            <span>Total Brand Kits</span>
            <div class="card-icon" style="background:#f3e8ff; color:#7c3aed;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
            </div>
        </div>
        <div class="card-number" style="color:#7c3aed;">{{ number_format($stats['total_kits']) }}</div>
        <div class="card-subtext">Configured identity profiles</div>
    </div>

    <div class="kpi-bk-card">
        <div class="card-head">
            <span>Default Kits</span>
            <div class="card-icon" style="background:#eff6ff; color:#1677ff;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/></svg>
            </div>
        </div>
        <div class="card-number" style="color:#1677ff;">{{ number_format($stats['default_kits']) }}</div>
        <div class="card-subtext">Primary tenant default setups</div>
    </div>

    <div class="kpi-bk-card">
        <div class="card-head">
            <span>Businesses Covered</span>
            <div class="card-icon" style="background:#ecfdf5; color:#059669;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M3 21h18M3 7v14M21 7v14M6 11h4M6 15h4M14 11h4M14 15h4M9 3h6v4H9z"/></svg>
            </div>
        </div>
        <div class="card-number" style="color:#059669;">{{ number_format($stats['total_businesses']) }}</div>
        <div class="card-subtext">Active tenant organizations</div>
    </div>

    <div class="kpi-bk-card">
        <div class="card-head">
            <span>Custom Typography</span>
            <div class="card-icon" style="background:#fef3c7; color:#d97706;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="4 7 4 4 20 4 20 7"/><line x1="9" y1="20" x2="15" y2="20"/><line x1="12" y1="4" x2="12" y2="20"/></svg>
            </div>
        </div>
        <div class="card-number" style="color:#d97706;">{{ number_format($stats['custom_typography']) }}</div>
        <div class="card-subtext">Heading / body font configured</div>
    </div>
</div>

<!-- Search & Filter Card -->
<div class="filter-card">
    <form method="GET" action="{{ route('platform-admin.brand-kits.index') }}" style="display:flex; gap:12px; flex-wrap:wrap; align-items:center;">
        <input type="text" name="q" value="{{ $q }}" placeholder="Search by kit name, business, tone of voice, font..." class="input" style="min-width:260px; flex:1;">

        <select name="business_id" class="input" style="min-width:180px;">
            <option value="all">All Businesses</option>
            @foreach($businesses as $b)
                <option value="{{ $b->id }}" {{ (string) $businessId === (string) $b->id ? 'selected' : '' }}>{{ $b->name }}</option>
            @endforeach
        </select>

        <select name="is_default" class="input" style="min-width:140px;">
            <option value="">All Types</option>
            <option value="1" {{ $isDefault === '1' ? 'selected' : '' }}>Default Only</option>
            <option value="0" {{ $isDefault === '0' ? 'selected' : '' }}>Secondary Only</option>
        </select>

        <button type="submit" class="btn">Filter</button>
        @if($q !== '' || ($businessId !== null && $businessId !== 'all') || $isDefault !== null)
            <a href="{{ route('platform-admin.brand-kits.index') }}" class="btn secondary">Clear</a>
        @endif
    </form>
</div>

<!-- Brand Kits Data Table -->
<div class="cool-table-card">
    @if($brandKits && $brandKits->count() > 0)
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Kit Name</th>
                        <th>Tenant Business</th>
                        <th>Color Palette</th>
                        <th>Typography Fonts</th>
                        <th>Tone of Voice</th>
                        <th>Brand Rules</th>
                        <th>Created</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($brandKits as $kit)
                    <tr>
                        <td>
                            <div style="display:flex; align-items:center; gap:10px;">
                                @php
                                    $isVid = !empty($kit->logo_path) && preg_match('/\.(mp4|webm|ogg|mov)$/i', $kit->logo_path);
                                    $mediaKind = $isVid ? 'video' : 'image';
                                @endphp
                                @if(!empty($kit->logo_path))
                                    <button type="button" 
                                            class="media-thumbnail-btn" 
                                            onclick="openPreviewModal(
                                                '{{ $mediaKind }}', 
                                                '{{ addslashes($kit->logo_path) }}', 
                                                '{{ addslashes($kit->name ?: 'Brand Kit') }}'
                                            )"
                                            title="Click to view full preview">
                                        @if($isVid)
                                            <div class="video-play-overlay">
                                                <svg width="14" height="14" viewBox="0 0 24 24" fill="currentColor"><polygon points="5 3 19 12 5 21 5 3"></polygon></svg>
                                            </div>
                                        @else
                                            <img src="{{ $kit->logo_path }}" alt="Logo" loading="lazy">
                                        @endif
                                    </button>
                                @else
                                    <div class="media-placeholder-icon" style="width:44px; height:44px; border-radius:8px; background:#f1f5f9; display:inline-flex; align-items:center; justify-content:center; color:#94a3b8; border:1.5px solid #e2e8f0;" title="No logo uploaded">
                                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><polyline points="21 15 16 10 5 21"></polyline></svg>
                                    </div>
                                @endif
                                <div>
                                    <div style="font-weight:750; color:var(--navy);">{{ $kit->name ?: 'Untitled Brand Kit' }}</div>
                                    @if($kit->is_default)
                                        <span class="default-badge">DEFAULT KIT</span>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td>
                            @if(!empty($kit->business_public_id))
                                <a href="{{ route('platform-admin.businesses.show', $kit->business_public_id) }}" style="font-weight:700; color:var(--blue); text-decoration:none;">
                                    {{ $kit->business_name }}
                                </a>
                            @else
                                <span style="font-weight:600; color:var(--navy);">{{ $kit->business_name ?? 'Tenant #' . $kit->business_id }}</span>
                            @endif
                        </td>
                        <td>
                            <div class="color-dot-stack">
                                @if(!empty($kit->primary_color))
                                    <span class="color-swatch-bubble" style="background:{{ preg_match('/^#([a-f0-9]{3}|[a-f0-9]{6})$/i', (string) $kit->primary_color) ? $kit->primary_color : '#cccccc' }};" title="Primary: {{ $kit->primary_color }}" onclick="copyText(@js((string) $kit->primary_color))"></span>
                                @endif
                                @if(!empty($kit->secondary_color))
                                    <span class="color-swatch-bubble" style="background:{{ preg_match('/^#([a-f0-9]{3}|[a-f0-9]{6})$/i', (string) $kit->secondary_color) ? $kit->secondary_color : '#cccccc' }};" title="Secondary: {{ $kit->secondary_color }}" onclick="copyText(@js((string) $kit->secondary_color))"></span>
                                @endif
                                @if(!empty($kit->accent_color))
                                    <span class="color-swatch-bubble" style="background:{{ preg_match('/^#([a-f0-9]{3}|[a-f0-9]{6})$/i', (string) $kit->accent_color) ? $kit->accent_color : '#cccccc' }};" title="Accent: {{ $kit->accent_color }}" onclick="copyText(@js((string) $kit->accent_color))"></span>
                                @endif
                                <span style="font-size:11px; color:var(--muted); font-family:monospace; margin-left:4px;">
                                    {{ $kit->primary_color ?: 'None' }}
                                </span>
                            </div>
                        </td>
                        <td>
                            <div style="font-size:12px; color:var(--navy); font-weight:700;">{{ $kit->font_heading ?: 'Default' }}</div>
                            @if(!empty($kit->font_body))
                                <div style="font-size:11px; color:var(--muted);">Body: {{ $kit->font_body }}</div>
                            @endif
                        </td>
                        <td>
                            @if(!empty($kit->tone_of_voice))
                                <span style="font-size:11px; background:#eff6ff; color:#1d4ed8; padding:3px 8px; border-radius:6px; font-weight:600; display:inline-block; max-width:200px; white-space:nowrap; overflow:hidden; text-overflow:ellipsis;" title="{{ $kit->tone_of_voice }}">
                                    {{ $kit->tone_of_voice }}
                                </span>
                            @else
                                <span style="font-size:11px; color:var(--muted);">Standard</span>
                            @endif
                        </td>
                        <td>
                            @php
                                $rulesCount = 0;
                                if (!empty($kit->brand_rules)) {
                                    $decoded = is_string($kit->brand_rules) ? json_decode($kit->brand_rules, true) : $kit->brand_rules;
                                    $rulesCount = is_array($decoded) ? count($decoded) : 1;
                                }
                            @endphp
                            @if($rulesCount > 0)
                                <span style="font-size:11px; background:#f1f5f9; color:#475569; padding:2px 8px; border-radius:12px; font-weight:700;">
                                    {{ $rulesCount }} {{ $rulesCount === 1 ? 'Rule' : 'Rules' }}
                                </span>
                            @else
                                <span style="font-size:11px; color:var(--muted);">&mdash;</span>
                            @endif
                        </td>
                        <td>
                            <span style="font-size:12px; color:var(--muted);">
                                {{ $kit->created_at ? \Carbon\Carbon::parse($kit->created_at)->format('d M Y') : 'N/A' }}
                            </span>
                        </td>
                        <td style="text-align:right;">
                            <div class="action-btn-group">
                                <!-- View Details Button -->
                                <button type="button" class="action-btn-view" onclick="openDetailsModal({{ json_encode($kit) }})" title="View Details">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                    View
                                </button>

                                <!-- Edit Button -->
                                <a href="{{ route('platform-admin.brand-kits.edit', $kit->id) }}" class="action-btn-edit" title="Edit Brand Kit">
                                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                    Edit
                                </a>

                                <!-- Delete Button -->
                                <form method="POST" action="{{ route('platform-admin.brand-kits.destroy', $kit->id) }}" onsubmit="return confirm('Are you sure you want to delete brand kit \'{{ addslashes($kit->name) }}\'? This cannot be undone.');" style="margin:0; display:inline;">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="action-btn-delete" title="Delete Brand Kit">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div style="padding:16px 20px; border-top:1px solid #edf1f7;">
            {{ $brandKits->links() }}
        </div>
    @else
        <div style="padding:60px 20px; text-align:center; color:var(--muted);">
            <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="opacity:0.35; margin-bottom:12px;"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
            <div style="font-weight:800; font-size:16px; color:var(--navy);">No Brand Identity Kits Found</div>
            <div style="font-size:13px; margin-top:4px; max-width:420px; margin-left:auto; margin-right:auto;">
                No brand kits matched your current filter criteria. You can create a new kit or reset search filters.
            </div>
            <div style="margin-top:18px;">
                <a href="{{ route('platform-admin.brand-kits.create') }}" class="btn" style="padding:8px 18px; font-size:13px; font-weight:700; text-decoration:none;">Create First Brand Kit</a>
            </div>
        </div>
    @endif
</div>

<!-- ========================================== -->
<!-- 1. MEDIA PREVIEW MODAL (AI Requests & Brand Ambassador Style) -->
<!-- ========================================== -->
<div id="aiMediaModal" class="ai-modal-backdrop" onclick="handleBackdropClick(event)">
    <div class="ai-modal-dialog" onclick="event.stopPropagation()">
        <div class="ai-modal-header">
            <div class="ai-modal-title">
                <span id="modalMediaKindBadge" class="badge" style="background:#e0e7ff; color:#2563eb; font-weight:700;">Image Preview</span>
                <span id="modalRecordTitle">Brand Logo Preview</span>
            </div>
            <button type="button" class="ai-modal-close" onclick="closePreviewModal()">&times;</button>
        </div>
        <div class="ai-modal-body">
            <div id="modalMediaWrap" class="ai-modal-media-wrap">
                <!-- Dynamically populated img or video tag -->
            </div>
        </div>
        <div class="ai-modal-footer">
            <div id="modalMediaNotice" style="font-size:12px; color:var(--muted);">
                Clicking outside or pressing Escape closes this window.
            </div>
            <div style="display:flex; gap:10px; align-items:center;">
                <a id="modalExternalLink" href="#" target="_blank" class="btn secondary" style="font-size:12px; padding:7px 12px; text-decoration:none;">Open Media</a>
                <button type="button" class="btn secondary" onclick="closePreviewModal()" style="font-size:12px; padding:7px 12px;">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- ========================================== -->
<!-- 2. BRAND KIT DETAILS MODAL -->
<!-- ========================================== -->
<div class="modal-overlay" id="brandKitDetailsModal" onclick="closeDetailsModal(event)">
    <div class="details-modal-card" onclick="event.stopPropagation()">
        <!-- Header Banner with Dynamic Gradient -->
        <div class="details-modal-banner" id="modalBanner">
            <button type="button" class="details-modal-close-btn" onclick="closeDetailsModal()" title="Close">&times;</button>
            <div class="details-modal-logo" id="modalLogoWrapper" onclick="viewModalLogoEnlarged()" title="Click to view enlarged logo">
                <img id="modalLogoImg" src="" alt="Brand Logo">
                <div id="modalLogoPlaceholder" style="display:none; width:100%; height:100%; align-items:center; justify-content:center; background:#f1f5f9; color:#475569; font-weight:800; font-size:18px;">
                    BK
                </div>
            </div>
        </div>

        <div class="details-modal-body">
            <!-- Title & Business -->
            <div style="display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:18px; flex-wrap:wrap; gap:10px;">
                <div>
                    <h2 id="modalKitName" style="margin:0; font-size:20px; font-weight:900; color:var(--navy); letter-spacing:-0.3px;">
                        Kit Title
                    </h2>
                    <div style="font-size:13px; color:var(--muted); margin-top:2px;">
                        Tenant: <b id="modalBusinessName" style="color:var(--navy);">Business</b>
                        <span id="modalBusinessLinkWrap" style="margin-left:6px;"></span>
                    </div>
                </div>
                <div id="modalDefaultBadgeWrap"></div>
            </div>

            <!-- Color Palette Section -->
            <div class="modal-section-title">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><path d="M12 2a7 7 0 0 0 7 7c0 2-2 3-2 3s1 1 1 3a3 3 0 0 1-3 3H9a7 7 0 0 1-7-7c0-5 4.5-9 10-9z"/></svg>
                Color Palette Swatches
            </div>
            <div class="palette-cards-grid">
                <!-- Primary -->
                <div class="palette-card-item">
                    <div class="palette-card-swatch" id="modalPrimarySwatch"></div>
                    <div>
                        <div style="font-size:10px; font-weight:800; color:#64748b; text-transform:uppercase;">Primary</div>
                        <div style="font-size:12px; font-weight:800; font-family:monospace; color:var(--navy);" id="modalPrimaryHex">#000000</div>
                    </div>
                    <button type="button" class="copy-hex-btn" id="modalCopyPrimaryBtn" onclick="copyModalHex('modalPrimaryHex')">Copy</button>
                </div>

                <!-- Secondary -->
                <div class="palette-card-item">
                    <div class="palette-card-swatch" id="modalSecondarySwatch"></div>
                    <div>
                        <div style="font-size:10px; font-weight:800; color:#64748b; text-transform:uppercase;">Secondary</div>
                        <div style="font-size:12px; font-weight:800; font-family:monospace; color:var(--navy);" id="modalSecondaryHex">#000000</div>
                    </div>
                    <button type="button" class="copy-hex-btn" id="modalCopySecondaryBtn" onclick="copyModalHex('modalSecondaryHex')">Copy</button>
                </div>

                <!-- Accent -->
                <div class="palette-card-item">
                    <div class="palette-card-swatch" id="modalAccentSwatch"></div>
                    <div>
                        <div style="font-size:10px; font-weight:800; color:#64748b; text-transform:uppercase;">Accent</div>
                        <div style="font-size:12px; font-weight:800; font-family:monospace; color:var(--navy);" id="modalAccentHex">#000000</div>
                    </div>
                    <button type="button" class="copy-hex-btn" id="modalCopyAccentBtn" onclick="copyModalHex('modalAccentHex')">Copy</button>
                </div>
            </div>

            <!-- Typography & Font Sample Section -->
            <div class="modal-section-title">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="4 7 4 4 20 4 20 7"/><line x1="9" y1="20" x2="15" y2="20"/><line x1="12" y1="4" x2="12" y2="20"/></svg>
                Typography Guidelines
            </div>
            <div style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:14px; padding:14px 16px; margin-bottom:20px;">
                <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-bottom:10px; padding-bottom:10px; border-bottom:1px solid #edf2f7;">
                    <div>
                        <span style="font-size:10px; font-weight:800; color:#64748b; text-transform:uppercase;">Heading Font:</span>
                        <div id="modalHeadingFont" style="font-size:14px; font-weight:800; color:var(--navy);">Inter</div>
                    </div>
                    <div>
                        <span style="font-size:10px; font-weight:800; color:#64748b; text-transform:uppercase;">Body Font:</span>
                        <div id="modalBodyFont" style="font-size:14px; font-weight:800; color:var(--navy);">Inter</div>
                    </div>
                </div>
                <div>
                    <div id="modalSampleHeading" style="font-size:16px; font-weight:800; color:var(--navy); margin-bottom:4px;">
                        The Quick Brown Fox Jumps Over The Lazy Dog
                    </div>
                    <div id="modalSampleBody" style="font-size:12px; color:#475569; line-height:1.5;">
                        Standard paragraph copy rendering in the configured body typeface. This styling is automatically passed into prompt generation rules and creative text overlays.
                    </div>
                </div>
            </div>

            <!-- Tone of Voice Section -->
            <div class="modal-section-title">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                Brand Voice &amp; Tone Guidelines
            </div>
            <div style="background:#eff6ff; border:1px solid #bfdbfe; border-radius:12px; padding:12px 16px; margin-bottom:20px;">
                <div id="modalToneText" style="font-size:13px; font-weight:600; color:#1e40af; line-height:1.5;">
                    Professional &amp; Trustworthy
                </div>
            </div>

            <!-- Brand Rules Section -->
            <div class="modal-section-title">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="9 11 12 14 22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                Brand Rules &amp; Strict Guidelines
            </div>
            <div id="modalRulesContainer" style="background:#f8fafc; border:1px solid #e2e8f0; border-radius:12px; padding:12px 16px; margin-bottom:14px; font-size:12px; color:#334155;">
                <!-- Filled dynamically -->
            </div>

            <!-- Timestamps -->
            <div style="display:flex; justify-content:space-between; align-items:center; font-size:11px; color:#94a3b8; padding-top:10px; border-top:1px solid #f1f5f9;">
                <span>Created: <b id="modalCreatedAt" style="color:#64748b;">N/A</b></span>
                <span>Updated: <b id="modalUpdatedAt" style="color:#64748b;">N/A</b></span>
            </div>
        </div>

        <div class="details-modal-footer">
            <button type="button" class="btn secondary" onclick="closeDetailsModal()" style="font-size:13px;">
                Close
            </button>
            <a id="modalEditBtn" href="#" class="btn" style="font-size:13px; display:inline-flex; align-items:center; gap:6px; text-decoration:none;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                Edit Brand Kit
            </a>
        </div>
    </div>
</div>

<script>
// ==========================================
// 1. MEDIA PREVIEW MODAL HANDLERS (Same as AI Requests & Brand Ambassador)
// ==========================================
let currentModalLogoUrl = '';
let currentModalKitName = '';

function openPreviewModal(kind, mediaUrl, recordTitle) {
    const modal = document.getElementById('aiMediaModal');
    const wrap = document.getElementById('modalMediaWrap');
    const title = document.getElementById('modalRecordTitle');
    const kindBadge = document.getElementById('modalMediaKindBadge');
    const externalLink = document.getElementById('modalExternalLink');

    currentModalLogoUrl = mediaUrl || '';
    currentModalKitName = recordTitle || 'Brand Logo';

    title.textContent = currentModalKitName;
    kindBadge.textContent = kind === 'video' ? 'Video Preview' : 'Image Preview';
    kindBadge.style.background = kind === 'video' ? '#f3e8ff' : '#e0e7ff';
    kindBadge.style.color = kind === 'video' ? '#7c3aed' : '#2563eb';

    wrap.innerHTML = '';

    if (mediaUrl && mediaUrl.trim() !== '') {
        externalLink.href = mediaUrl;
        externalLink.style.display = 'inline-block';

        if (kind === 'video') {
            const video = document.createElement('video');
            video.src = mediaUrl;
            video.controls = true;
            video.autoplay = true;
            video.playsInline = true;
            wrap.appendChild(video);
        } else {
            const img = document.createElement('img');
            img.src = mediaUrl;
            img.alt = recordTitle || 'Brand Logo';
            wrap.appendChild(img);
        }
    } else {
        externalLink.style.display = 'none';
        wrap.innerHTML = '<div style="color:#94a3b8; text-align:center; padding:40px 20px;">' +
            '<svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" style="margin:0 auto 10px; display:block;"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="17 8 12 3 7 8"></polyline><line x1="12" y1="3" x2="12" y2="15"></line></svg>' +
            '<p style="margin:0; font-weight:600;">Media file not yet ready or path unavailable</p>' +
            '</div>';
    }

    modal.classList.add('open');
    document.body.style.overflow = 'hidden';
}

function closePreviewModal() {
    const modal = document.getElementById('aiMediaModal');
    if (!modal) return;
    const wrap = document.getElementById('modalMediaWrap');
    if (wrap) {
        const video = wrap.querySelector('video');
        if (video) {
            video.pause();
        }
    }
    modal.classList.remove('open');
    if (!document.getElementById('brandKitDetailsModal') || !document.getElementById('brandKitDetailsModal').classList.contains('active')) {
        document.body.style.overflow = '';
    }
}

function handleBackdropClick(event) {
    if (event.target.id === 'aiMediaModal') {
        closePreviewModal();
    }
}

function viewModalLogoEnlarged() {
    if (currentModalLogoUrl) {
        const isVid = /\.(mp4|webm|ogg|mov)$/i.test(currentModalLogoUrl);
        openPreviewModal(isVid ? 'video' : 'image', currentModalLogoUrl, currentModalKitName);
    }
}

// ==========================================
// 2. BRAND KIT DETAILS MODAL HANDLERS
// ==========================================
function openDetailsModal(kit) {
    if (!kit) return;
    currentModalLogoUrl = kit.logo_path || '';
    currentModalKitName = kit.name || 'Brand Kit';

    // Banner gradient
    const pColor = kit.primary_color || '#082b54';
    const sColor = kit.secondary_color || '#08a873';
    document.getElementById('modalBanner').style.background = `linear-gradient(135deg, ${pColor} 0%, ${sColor} 100%)`;

    // Logo image and placeholder
    const logoImg = document.getElementById('modalLogoImg');
    const logoWrap = document.getElementById('modalLogoWrapper');
    const logoPlaceholder = document.getElementById('modalLogoPlaceholder');

    if (kit.logo_path) {
        logoImg.src = kit.logo_path;
        logoImg.style.display = 'block';
        if (logoPlaceholder) logoPlaceholder.style.display = 'none';
        logoWrap.title = 'Click to inspect full logo';
        logoWrap.style.cursor = 'pointer';
    } else {
        logoImg.style.display = 'none';
        if (logoPlaceholder) {
            logoPlaceholder.style.display = 'flex';
            const initials = kit.name ? kit.name.substring(0, 2).toUpperCase() : 'BK';
            logoPlaceholder.textContent = initials;
        }
        logoWrap.title = 'No logo uploaded';
        logoWrap.style.cursor = 'default';
    }

    // Title & Business
    document.getElementById('modalKitName').textContent = kit.name || 'Untitled Brand Kit';
    document.getElementById('modalBusinessName').textContent = kit.business_name || ('Tenant #' + kit.business_id);

    const linkWrap = document.getElementById('modalBusinessLinkWrap');
    if (kit.business_public_id) {
        linkWrap.innerHTML = `<a href="/admin/businesses/${kit.business_public_id}" target="_blank" style="color:var(--blue); font-size:12px; font-weight:700; text-decoration:none;">View Business Profile &rarr;</a>`;
    } else {
        linkWrap.innerHTML = '';
    }

    // Default badge
    const badgeWrap = document.getElementById('modalDefaultBadgeWrap');
    if (kit.is_default == '1' || kit.is_default == 1) {
        badgeWrap.innerHTML = `<span class="default-badge" style="font-size:11px; padding:3px 10px;">DEFAULT KIT</span>`;
    } else {
        badgeWrap.innerHTML = `<span style="font-size:11px; color:#64748b; background:#f1f5f9; padding:3px 8px; border-radius:6px; font-weight:600;">SECONDARY KIT</span>`;
    }

    // Colors
    setupPaletteItem('modalPrimarySwatch', 'modalPrimaryHex', kit.primary_color || '#082b54');
    setupPaletteItem('modalSecondarySwatch', 'modalSecondaryHex', kit.secondary_color || '#08a873');
    setupPaletteItem('modalAccentSwatch', 'modalAccentHex', kit.accent_color || '#0e8e8c');

    // Typography
    const hFont = kit.font_heading || 'Plus Jakarta Sans';
    const bFont = kit.font_body || 'Inter';
    document.getElementById('modalHeadingFont').textContent = hFont;
    document.getElementById('modalBodyFont').textContent = bFont;

    const sampleH = document.getElementById('modalSampleHeading');
    sampleH.style.fontFamily = hFont;
    sampleH.textContent = `${hFont} Heading Sample`;

    const sampleB = document.getElementById('modalSampleBody');
    sampleB.style.fontFamily = bFont;

    // Tone
    document.getElementById('modalToneText').textContent = kit.tone_of_voice || 'Standard Professional Tone';

    // Rules
    const rulesBox = document.getElementById('modalRulesContainer');
    if (kit.brand_rules) {
        let rulesArr = [];
        try {
            const parsed = typeof kit.brand_rules === 'string' ? JSON.parse(kit.brand_rules) : kit.brand_rules;
            if (Array.isArray(parsed)) {
                rulesArr = parsed;
            } else {
                rulesArr = [kit.brand_rules];
            }
        } catch (e) {
            rulesArr = String(kit.brand_rules).split(/[\r\n;]+/).filter(Boolean);
        }

        if (rulesArr.length > 0) {
            let html = '<ul style="margin:0; padding-left:18px; line-height:1.7;">';
            rulesArr.forEach(r => {
                html += `<li>${escapeHtml(r)}</li>`;
            });
            html += '</ul>';
            rulesBox.innerHTML = html;
        } else {
            rulesBox.innerHTML = '<span style="color:#94a3b8; font-style:italic;">No strict brand rules configured.</span>';
        }
    } else {
        rulesBox.innerHTML = '<span style="color:#94a3b8; font-style:italic;">No strict brand rules configured.</span>';
    }

    // Timestamps
    document.getElementById('modalCreatedAt').textContent = kit.created_at ? kit.created_at : 'N/A';
    document.getElementById('modalUpdatedAt').textContent = kit.updated_at ? kit.updated_at : 'N/A';

    // Edit link
    document.getElementById('modalEditBtn').href = `/admin/brand-kits/${kit.id}/edit`;

    const modal = document.getElementById('brandKitDetailsModal');
    modal.classList.add('active');
    document.body.style.overflow = 'hidden';
}

function setupPaletteItem(swatchId, hexId, color) {
    const swatch = document.getElementById(swatchId);
    const hex = document.getElementById(hexId);
    swatch.style.backgroundColor = color;
    hex.textContent = color;
}

function closeDetailsModal(e) {
    if (e && e.target !== e.currentTarget && !e.target.closest('button')) {
        return;
    }
    const modal = document.getElementById('brandKitDetailsModal');
    modal.classList.remove('active');
    document.body.style.overflow = '';
}

// Copy to clipboard helper
function copyModalHex(elementId) {
    const text = document.getElementById(elementId).textContent.trim();
    navigator.clipboard.writeText(text).then(() => {
        const btn = document.querySelector(`[onclick="copyModalHex('${elementId}')"]`);
        if (btn) {
            const original = btn.textContent;
            btn.textContent = 'Copied!';
            btn.style.background = '#dcfce7';
            btn.style.color = '#15803d';
            setTimeout(() => {
                btn.textContent = original;
                btn.style.background = '';
                btn.style.color = '';
            }, 1500);
        }
    });
}

function copyText(txt) {
    navigator.clipboard.writeText(txt);
}

function escapeHtml(str) {
    return String(str)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

// Escape key closes modals
window.addEventListener('keydown', (e) => {
    if (e.key === 'Escape') {
        const mediaModal = document.getElementById('aiMediaModal');
        if (mediaModal && mediaModal.classList.contains('open')) {
            closePreviewModal();
            return;
        }
        const details = document.getElementById('brandKitDetailsModal');
        if (details && details.classList.contains('active')) {
            closeDetailsModal();
        }
    }
});
</script>
@endsection
