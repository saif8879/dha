@extends('admin-panel.layout')
@section('title', 'Generation Control & AI Models')

@section('content')
<style>
/* Modern Glass & Dashboard Variables */
:root {
    --gc-blue: #1677ff;
    --gc-indigo: #6366f1;
    --gc-purple: #7c3aed;
    --gc-emerald: #059669;
    --gc-amber: #d97706;
    --gc-rose: #e11d48;
}

.gc-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    flex-wrap: wrap;
    gap: 16px;
    margin-bottom: 24px;
}

.page-badge-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 12px;
    border-radius: 20px;
    background: #eff6ff;
    color: #1677ff;
    font-size: 12px;
    font-weight: 700;
    border: 1px solid #bfdbfe;
    margin-bottom: 8px;
}

.header-actions {
    display: flex;
    gap: 10px;
    flex-wrap: wrap;
}

.btn-nav-action {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 9px 16px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
}
.btn-nav-action.primary {
    background: linear-gradient(135deg, #1677ff 0%, #0052cc 100%);
    color: #ffffff;
    box-shadow: 0 4px 14px rgba(22, 119, 255, 0.25);
}
.btn-nav-action.primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 18px rgba(22, 119, 255, 0.35);
}
.btn-nav-action.secondary {
    background: #ffffff;
    color: var(--navy);
    border: 1px solid #d9e2ef;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);
}
.btn-nav-action.secondary:hover {
    background: #f8fafc;
    border-color: #cbd5e1;
    transform: translateY(-2px);
}

/* KPI Cards Grid */
.kpi-gc-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 18px;
    margin-bottom: 28px;
}

.kpi-gc-card {
    position: relative;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 20px;
    border-radius: 16px;
    background: #ffffff;
    border: 1px solid #e3eaf4;
    box-shadow: 0 4px 20px rgba(6, 26, 58, 0.05);
    transition: all 0.28s cubic-bezier(0.4, 0, 0.2, 1);
}
.kpi-gc-card:hover {
    transform: translateY(-4px);
}

.kpi-gc-card.card-models {
    border-left: 4px solid #1677ff;
    background: linear-gradient(145deg, #ffffff 0%, #eff6ff 100%);
}
.kpi-gc-card.card-models:hover {
    box-shadow: 0 14px 28px rgba(22, 119, 255, 0.16);
    border-color: #1677ff;
}

.kpi-gc-card.card-active {
    border-left: 4px solid #059669;
    background: linear-gradient(145deg, #ffffff 0%, #ecfdf5 100%);
}
.kpi-gc-card.card-active:hover {
    box-shadow: 0 14px 28px rgba(5, 150, 105, 0.16);
    border-color: #059669;
}

.kpi-gc-card.card-jobs {
    border-left: 4px solid #6366f1;
    background: linear-gradient(145deg, #ffffff 0%, #f5f3ff 100%);
}
.kpi-gc-card.card-jobs:hover {
    box-shadow: 0 14px 28px rgba(99, 102, 241, 0.16);
    border-color: #6366f1;
}

.kpi-gc-card.card-pending {
    border-left: 4px solid #d97706;
    background: linear-gradient(145deg, #ffffff 0%, #fffbeb 100%);
}
.kpi-gc-card.card-pending:hover {
    box-shadow: 0 14px 28px rgba(217, 119, 6, 0.16);
    border-color: #d97706;
}

.kpi-gc-card .card-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.kpi-gc-card .card-label {
    font-size: 13px;
    font-weight: 700;
    color: var(--navy);
    letter-spacing: 0.2px;
}
.kpi-gc-card .icon-box {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: all 0.25s ease;
}

.kpi-gc-card.card-models .icon-box { background: #dbeafe; color: #1677ff; }
.kpi-gc-card.card-models:hover .icon-box { background: #1677ff; color: #fff; transform: scale(1.1) rotate(-4deg); }

.kpi-gc-card.card-active .icon-box { background: #d1fae5; color: #059669; }
.kpi-gc-card.card-active:hover .icon-box { background: #059669; color: #fff; transform: scale(1.1) rotate(4deg); }

.kpi-gc-card.card-jobs .icon-box { background: #e0e7ff; color: #6366f1; }
.kpi-gc-card.card-jobs:hover .icon-box { background: #6366f1; color: #fff; transform: scale(1.1) rotate(-4deg); }

.kpi-gc-card.card-pending .icon-box { background: #fef3c7; color: #d97706; }
.kpi-gc-card.card-pending:hover .icon-box { background: #d97706; color: #fff; transform: scale(1.1) rotate(4deg); }

.kpi-gc-card .kpi-val {
    font-size: 28px;
    font-weight: 850;
    color: var(--navy);
    margin: 12px 0 6px;
    line-height: 1.1;
}
.kpi-gc-card .kpi-sub {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 11px;
    font-weight: 600;
    padding: 3px 10px;
    border-radius: 12px;
    width: fit-content;
}
.kpi-gc-card.card-models .kpi-sub { color: #0369a1; background: #e0f2fe; border: 1px solid #bae6fd; }
.kpi-gc-card.card-active .kpi-sub { color: #065f46; background: #d1fae5; border: 1px solid #a7f3d0; }
.kpi-gc-card.card-jobs .kpi-sub { color: #4338ca; background: #eef2ff; border: 1px solid #c7d2fe; }
.kpi-gc-card.card-pending .kpi-sub { color: #92400e; background: #fef3c7; border: 1px solid #fde68a; }

/* Filter Tabs - Modern Segmented Capsule Bar */
.models-tabs-strip {
    display: inline-flex;
    background: #e9eff7;
    padding: 5px;
    border-radius: 14px;
    gap: 6px;
    margin-bottom: 24px;
}
.tab-filter-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 9px 18px;
    font-size: 13px;
    font-weight: 700;
    color: #64748b;
    background: transparent;
    border: none;
    cursor: pointer;
    transition: all 0.22s ease;
    border-radius: 10px;
}
.tab-filter-btn:hover {
    color: var(--navy);
    background: rgba(255, 255, 255, 0.6);
}
.tab-filter-btn.active {
    color: var(--navy);
    background: #ffffff;
    font-weight: 800;
    box-shadow: 0 2px 8px rgba(6, 26, 58, 0.08);
}
.tab-badge {
    padding: 2px 7px;
    border-radius: 10px;
    font-size: 11px;
    font-weight: 800;
    background: #dde5f0;
    color: #475569;
}
.tab-filter-btn.active .tab-badge {
    background: #eff6ff;
    color: #1677ff;
}

/* =======================================================
   NEW BORDERLESS STUDIO DESIGN FOR MODEL ITEMS
   Completely distinct from KPI cards: No borders,
   elevated soft canvas, ambient aura hover, capsule inputs.
   ======================================================= */
.model-card-item {
    position: relative;
    background: #ffffff;
    border: none !important;
    border-radius: 20px;
    box-shadow: 0 4px 22px rgba(6, 26, 58, 0.04);
    margin-bottom: 26px;
    overflow: hidden;
    transition: all 0.28s cubic-bezier(0.4, 0, 0.2, 1);
}

/* Dynamic Ambient Glow on Hover (No borders) */
.model-card-item.type-image:hover {
    transform: translateY(-3px);
    box-shadow: 0 16px 36px -4px rgba(2, 132, 199, 0.14), 0 4px 16px rgba(6, 26, 58, 0.04);
}
.model-card-item.type-video:hover {
    transform: translateY(-3px);
    box-shadow: 0 16px 36px -4px rgba(124, 58, 237, 0.14), 0 4px 16px rgba(6, 26, 58, 0.04);
}

/* Studio Header Row */
.model-header-row {
    padding: 18px 24px;
    background: linear-gradient(90deg, #f8fafc 0%, #ffffff 100%);
    border: none !important;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 14px;
}
.model-identity {
    display: flex;
    align-items: center;
    gap: 14px;
}

/* Studio Monogram / Avatar */
.model-avatar-icon {
    width: 44px;
    height: 44px;
    border-radius: 13px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    border: none;
    transition: all 0.25s ease;
}
.model-avatar-icon.avatar-video {
    background: linear-gradient(135deg, #ede9fe 0%, #ddd6fe 100%);
    color: #7c3aed;
}
.model-avatar-icon.avatar-image {
    background: linear-gradient(135deg, #e0f2fe 0%, #bae6fd 100%);
    color: #0284c7;
}
.model-card-item:hover .model-avatar-icon.avatar-video {
    background: linear-gradient(135deg, #7c3aed 0%, #6d28d9 100%);
    color: #ffffff;
    transform: scale(1.06);
    box-shadow: 0 6px 16px rgba(124, 58, 237, 0.3);
}
.model-card-item:hover .model-avatar-icon.avatar-image {
    background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%);
    color: #ffffff;
    transform: scale(1.06);
    box-shadow: 0 6px 16px rgba(2, 132, 199, 0.3);
}

/* Studio Tags (borderless, soft filled) */
.provider-tag {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 12px;
    border-radius: 20px;
    background: #0f172a;
    color: #ffffff;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 0.3px;
    border: none;
}
.pill-type-image {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 5px 12px;
    border-radius: 20px;
    background: #e0f2fe;
    color: #0369a1;
    font-size: 11px;
    font-weight: 750;
    border: none;
}
.pill-type-video {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 5px 12px;
    border-radius: 20px;
    background: #f3e8ff;
    color: #7e22ce;
    font-size: 11px;
    font-weight: 750;
    border: none;
}
.model-code-txt {
    font-family: monospace;
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    background: #f1f5f9;
    padding: 4px 10px;
    border-radius: 8px;
    border: none;
}

/* Studio Body */
.model-body-content {
    padding: 22px 24px;
}

.model-form-grid {
    display: grid;
    grid-template-columns: 1.5fr 1fr 1fr;
    gap: 18px;
    margin-bottom: 18px;
}
@media (max-width: 900px) {
    .model-form-grid {
        grid-template-columns: 1fr;
    }
}

.form-group-modern {
    display: flex;
    flex-direction: column;
    gap: 7px;
}
.form-group-modern label {
    font-size: 12px;
    font-weight: 750;
    color: #475569;
    display: flex;
    align-items: center;
    gap: 6px;
}

/* Capsule Studio Inputs (Borderless with soft backdrop) */
.input-modern {
    width: 100%;
    padding: 11px 15px;
    border-radius: 12px;
    border: 1.5px solid transparent;
    background: #f4f7fb;
    font-size: 13px;
    font-weight: 600;
    color: var(--navy);
    outline: none;
    transition: all 0.22s cubic-bezier(0.4, 0, 0.2, 1);
    box-sizing: border-box;
}
.input-modern:focus {
    background: #ffffff;
    border-color: #1677ff;
    box-shadow: 0 4px 16px rgba(22, 119, 255, 0.12);
}

/* Video Capabilities Studio Pod (Borderless soft tint) */
.video-caps-box {
    background: #faf8fe;
    border: none;
    border-radius: 16px;
    padding: 18px 20px;
    margin-bottom: 18px;
}
.video-caps-title {
    font-size: 12px;
    font-weight: 800;
    color: #7c3aed;
    text-transform: uppercase;
    letter-spacing: 0.6px;
    margin-bottom: 14px;
    display: flex;
    align-items: center;
    gap: 7px;
}
.video-caps-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
    gap: 14px;
}
.video-caps-box .input-modern {
    background: #ffffff;
    box-shadow: 0 1px 4px rgba(124, 58, 237, 0.04);
}
.video-caps-box .input-modern:focus {
    border-color: #7c3aed;
    box-shadow: 0 4px 16px rgba(124, 58, 237, 0.15);
}

/* Toggle Switch */
.switch-container {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    cursor: pointer;
    user-select: none;
}
.switch-box {
    position: relative;
    width: 44px;
    height: 24px;
    background: #cbd5e1;
    border-radius: 20px;
    transition: background 0.25s ease;
}
.switch-box::after {
    content: '';
    position: absolute;
    top: 2px;
    left: 2px;
    width: 20px;
    height: 20px;
    background: #ffffff;
    border-radius: 50%;
    transition: transform 0.25s ease;
    box-shadow: 0 1px 3px rgba(0,0,0,0.2);
}
input[type="checkbox"]:checked + .switch-box {
    background: #059669;
}
input[type="checkbox"]:checked + .switch-box::after {
    transform: translateX(20px);
}

/* Studio Footer */
.model-footer-row {
    padding: 16px 24px;
    background: #fafcff;
    border: none !important;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 14px;
}
.model-footer-row .input-modern {
    background: #ffffff;
    box-shadow: 0 1px 4px rgba(6, 26, 58, 0.04);
}
.reason-input-group {
    flex: 1;
    min-width: 280px;
}

.btn-save-model {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    padding: 10px 20px;
    border-radius: 12px;
    background: linear-gradient(135deg, #1677ff 0%, #0052cc 100%);
    color: #ffffff;
    font-weight: 750;
    font-size: 13px;
    border: none;
    cursor: pointer;
    box-shadow: 0 4px 14px rgba(22, 119, 255, 0.28);
    transition: all 0.2s ease;
}
.btn-save-model:hover {
    transform: translateY(-2px);
    box-shadow: 0 6px 20px rgba(22, 119, 255, 0.38);
}

/* Scheduled Jobs Table */
.table-card {
    background: #ffffff;
    border-radius: 16px;
    border: 1px solid #e3eaf4;
    box-shadow: 0 4px 20px rgba(6, 26, 58, 0.05);
    overflow: hidden;
    margin-top: 36px;
}
.table-card-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 16px 20px;
    border-bottom: 1px solid #edf1f7;
    background: #fafcff;
}
.table-card-title {
    font-size: 15px;
    font-weight: 800;
    color: var(--navy);
    display: flex;
    align-items: center;
    gap: 8px;
}

.table-jobs {
    width: 100%;
    border-collapse: collapse;
}
.table-jobs th {
    padding: 13px 16px;
    font-size: 11px;
    text-transform: uppercase;
    letter-spacing: 0.6px;
    color: #64748b;
    background: #f8fafc;
    border-bottom: 1px solid #e2e8f0;
    white-space: nowrap;
    font-weight: 700;
}
.table-jobs td {
    padding: 14px 16px;
    border-bottom: 1px solid #f1f5f9;
    vertical-align: middle;
    font-size: 13px;
    transition: background 0.15s ease;
}
.table-jobs tbody tr:hover td {
    background: #fbfdff;
}

.status-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
    text-transform: capitalize;
}
.status-pill.completed {
    background: #ecfdf5;
    color: #065f46;
    border: 1px solid #a7f3d0;
}
.status-pill.failed {
    background: #fef2f2;
    color: #991b1b;
    border: 1px solid #fecaca;
}
.status-pill.scheduled {
    background: #eff6ff;
    color: #1d4ed8;
    border: 1px solid #bfdbfe;
}
.status-pill.processing {
    background: #fefce8;
    color: #854d0e;
    border: 1px solid #fef08a;
}

.pulse-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    display: inline-block;
}
.pulse-dot.dot-green {
    background-color: #10b981;
    box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
    animation: pulse-ring 2s infinite;
}
.pulse-dot.dot-blue {
    background-color: #3b82f6;
    box-shadow: 0 0 0 0 rgba(59, 130, 246, 0.7);
    animation: pulse-ring 2s infinite;
}
.pulse-dot.dot-amber {
    background-color: #f59e0b;
    box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.7);
    animation: pulse-ring 2s infinite;
}
.pulse-dot.dot-red {
    background-color: #ef4444;
    box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7);
    animation: pulse-ring 2s infinite;
}
@keyframes pulse-ring {
    0% { transform: scale(0.95); box-shadow: 0 0 0 0 currentColor; }
    70% { transform: scale(1.1); box-shadow: 0 0 0 5px transparent; }
    100% { transform: scale(0.95); box-shadow: 0 0 0 0 transparent; }
}

.ref-code-box {
    font-family: monospace;
    font-size: 11px;
    color: #475569;
    background: #f1f5f9;
    padding: 4px 8px;
    border-radius: 6px;
    max-width: 250px;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    display: inline-block;
}
</style>

<!-- Header Section -->
<div class="gc-header">
    <div>
        <div class="page-badge-pill">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
            AI Generation Engine & Fleet
        </div>
        <h1 class="title" style="display:flex;align-items:center;gap:10px;">
            Image & Video Generation Control
        </h1>
        <div class="subtitle">Live database rate cards, upstream provider dispatch parameters, video motion capabilities, and asynchronous production queue monitoring.</div>
    </div>
    <div class="header-actions">
        <a href="{{ route('platform-admin.ai-requests.index') }}" class="btn-nav-action primary" title="View Full AI Requests Hub">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
            AI Requests Hub
        </a>
        <a href="{{ route('platform-admin.ai') }}" class="btn-nav-action secondary" title="Inspect Provider Dispatch Audits">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
            AI Operations
        </a>
        <a href="{{ route('platform-admin.credits') }}" class="btn-nav-action secondary" title="Inspect Credit Wallets">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
            Credit Wallets
        </a>
    </div>
</div>

@if($withoutKey->isNotEmpty())
<div role="alert" style="background:#fffbeb;border:1px solid #fde68a;color:#92400e;border-radius:12px;padding:14px 18px;margin-bottom:20px;font-size:13px;">
    <strong>{{ $withoutKey->count() }} active {{ Str::plural('model', $withoutKey->count()) }} cannot be used by customers.</strong>
    This server has no provider key for: {{ $withoutKey->implode(', ') }}.
    Add the key (for example APIMART_API_KEY) to the server's .env file, then run <code>php artisan config:cache</code>.
</div>
@endif

<!-- KPI Summary Cards -->
<div class="kpi-gc-grid">
    <!-- Total Models -->
    <div class="kpi-gc-card card-models">
        <div class="card-head">
            <span class="card-label">Registered AI Models</span>
            <div class="icon-box">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"/><line x1="8" y1="21" x2="16" y2="21"/><line x1="12" y1="17" x2="12" y2="21"/></svg>
            </div>
        </div>
        <div class="kpi-val">{{ number_format($summary['total_models']) }}</div>
        <div>
            <span class="kpi-sub">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="12 2 2 7 12 12 22 7 12 2"/><polyline points="2 17 12 22 22 17"/><polyline points="2 12 12 17 22 12"/></svg>
                Image & Video Engines
            </span>
        </div>
    </div>

    <!-- Active Serving Models -->
    <div class="kpi-gc-card card-active">
        <div class="card-head">
            <span class="card-label">Active & Serving</span>
            <div class="icon-box">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
            </div>
        </div>
        <div class="kpi-val">{{ number_format($summary['active_models']) }}</div>
        <div>
            <span class="kpi-sub">
                <span class="pulse-dot dot-green"></span>
                Serving App & Web Clients
            </span>
        </div>
    </div>

    <!-- Total Scheduled Jobs -->
    <div class="kpi-gc-card card-jobs">
        <div class="card-head">
            <span class="card-label">Dispatched Queue Jobs</span>
            <div class="icon-box">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/></svg>
            </div>
        </div>
        <div class="kpi-val">{{ number_format($summary['total_jobs']) }}</div>
        <div>
            <span class="kpi-sub">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                Generation Pipeline
            </span>
        </div>
    </div>

    <!-- Pending Queue Jobs -->
    <div class="kpi-gc-card card-pending">
        <div class="card-head">
            <span class="card-label">Awaiting Dispatch</span>
            <div class="icon-box">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
            </div>
        </div>
        <div class="kpi-val">{{ number_format($summary['pending_jobs']) }}</div>
        <div>
            <span class="kpi-sub">
                <span class="pulse-dot dot-amber"></span>
                In Job Schedule Queue
            </span>
        </div>
    </div>
</div>

<!-- Model Fleet Tabs (Segmented Capsule Control) -->
<div>
    <div class="models-tabs-strip">
        <button type="button" class="tab-filter-btn active" onclick="filterModelCards('all', this)">
            All Fleet Models <span class="tab-badge">{{ $models->count() }}</span>
        </button>
        <button type="button" class="tab-filter-btn" onclick="filterModelCards('image', this)">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
            Image Models <span class="tab-badge">{{ $models->where('model_type', 'image')->count() }}</span>
        </button>
        <button type="button" class="tab-filter-btn" onclick="filterModelCards('video', this)">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2" ry="2"/></svg>
            Video Models <span class="tab-badge">{{ $models->where('model_type', 'video')->count() }}</span>
        </button>
    </div>
</div>

<!-- Models Fleet Studio List (Clean Borderless Floating Pods) -->
<div id="modelsContainer">
    @foreach($models as $model)
        @php
            $settings = json_decode($model->settings ?? '{}', true) ?: [];
            $isVideo = $model->model_type === 'video';
            $modelCredits = (int)($settings['credits'] ?? 0);
            $estSec = (int)($settings['estimated_seconds'] ?? ($isVideo ? 120 : 30));
        @endphp
        <div class="model-card-item {{ $isVideo ? 'type-video' : 'type-image' }}" data-type="{{ $model->model_type }}">
            <form method="POST" action="{{ route('platform-admin.generation-control.models.update', $model->id) }}">
                @csrf
                @method('PATCH')

                <!-- Studio Card Header -->
                <div class="model-header-row">
                    <div class="model-identity">
                        <div class="model-avatar-icon {{ $isVideo ? 'avatar-video' : 'avatar-image' }}">
                            @if($isVideo)
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2" ry="2"/></svg>
                            @else
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                            @endif
                        </div>
                        <div style="display:flex;align-items:center;gap:8px;flex-wrap:wrap;">
                            <span class="provider-tag">
                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><path d="M12 16v-4M12 8h.01"/></svg>
                                {{ $model->provider_name ?? 'Provider' }}
                            </span>

                            @if($isVideo)
                                <span class="pill-type-video">
                                    Video Model
                                </span>
                            @else
                                <span class="pill-type-image">
                                    Image Model
                                </span>
                            @endif

                            <span class="model-code-txt">{{ $model->code }}</span>
                            @unless($model->has_key)<span class="model-code-txt" style="background:#fef3c7;color:#92400e;">No provider key</span>@endunless
                        </div>
                    </div>

                    <!-- Serving Toggle Switch -->
                    <label class="switch-container">
                        <span style="font-size:12px;font-weight:750;color:var(--navy);">
                            {{ $model->is_active ? 'Online & Serving' : 'Offline / Inactive' }}
                        </span>
                        <input type="checkbox" name="is_active" value="1" @checked($model->is_active) style="display:none;" onchange="this.previousElementSibling.innerText = this.checked ? 'Online & Serving' : 'Offline / Inactive'">
                        <div class="switch-box"></div>
                    </label>
                </div>

                <!-- Studio Card Body -->
                <div class="model-body-content">
                    <div class="model-form-grid">
                        <!-- Display Name -->
                        <div class="form-group-modern">
                            <label>Display Name (User Facing)</label>
                            <input class="input-modern" name="name" value="{{ $model->name }}" required placeholder="e.g. Cinematic Ultra HD">
                        </div>

                        <!-- Credits per generation -->
                        <div class="form-group-modern">
                            <label>
                                Rate Card (Credits / Gen)
                                <span style="font-size:11px;color:#059669;font-weight:800;" id="cashTag_{{ $model->id }}">
                                    ≈ ₹{{ number_format($modelCredits * 10) }}
                                </span>
                            </label>
                            <input class="input-modern" type="number" name="credits" min="0" max="100000" value="{{ $modelCredits }}" required
                                oninput="document.getElementById('cashTag_{{ $model->id }}').innerText = '≈ ₹' + (this.value * 10).toLocaleString()">
                        </div>

                        <!-- Estimated seconds -->
                        <div class="form-group-modern">
                            <label>Estimated Latency (Seconds)</label>
                            <input class="input-modern" type="number" name="estimated_seconds" min="1" max="7200" value="{{ $estSec }}">
                        </div>
                    </div>

                    <!-- Video Capabilities Expansion -->
                    @if($isVideo)
                        <div class="video-caps-box">
                            <div class="video-caps-title">
                                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2" ry="2"/></svg>
                                Advanced Video Motion Capabilities
                            </div>
                            <div class="video-caps-grid">
                                <div class="form-group-modern">
                                    <label>Supported Modes (csv)</label>
                                    <input class="input-modern" name="modes" value="{{ implode(',', $settings['modes'] ?? ['start_end','any_frame']) }}" placeholder="e.g. start_end,any_frame">
                                </div>

                                <div class="form-group-modern">
                                    <label>Aspect Ratios (csv)</label>
                                    <input class="input-modern" name="ratios" value="{{ implode(',', $settings['ratios'] ?? ['16:9','9:16']) }}" placeholder="16:9,9:16">
                                </div>

                                <div class="form-group-modern">
                                    <label>Resolutions (csv)</label>
                                    <input class="input-modern" name="resolutions" value="{{ implode(',', $settings['resolutions'] ?? ['720p']) }}" placeholder="720p,1080p">
                                </div>

                                <div class="form-group-modern">
                                    <label>Allowed Seconds (csv)</label>
                                    <input class="input-modern" name="durations" value="{{ implode(',', $settings['durations'] ?? [8]) }}" placeholder="4,8">
                                </div>

                                <div class="form-group-modern">
                                    <label>Min – Max Duration (sec)</label>
                                    <div style="display:flex;gap:6px;align-items:center;">
                                        <input class="input-modern" type="number" name="duration_min" value="{{ $settings['duration_min'] ?? 4 }}" min="1" max="30" style="width:70px;">
                                        <span>–</span>
                                        <input class="input-modern" type="number" name="duration_max" value="{{ $settings['duration_max'] ?? 8 }}" min="1" max="30" style="width:70px;">
                                        <span style="font-size:11px;color:#64748b;">sec</span>
                                    </div>
                                </div>

                                <div class="form-group-modern">
                                    <label>Max Reference Images</label>
                                    <input class="input-modern" type="number" name="max_references" value="{{ $settings['max_references'] ?? 3 }}" min="1" max="30">
                                </div>
                            </div>

                            <div style="margin-top:14px;">
                                <label style="display:inline-flex;align-items:center;gap:8px;font-size:13px;font-weight:700;color:#475569;cursor:pointer;">
                                    <input type="checkbox" name="generate_audio" value="1" @checked($settings['generate_audio'] ?? false) style="width:16px;height:16px;cursor:pointer;">
                                    <span>Supports Generated Audio / Sound Effects</span>
                                </label>
                            </div>
                        </div>
                    @endif
                </div>

                <!-- Studio Footer with Audit Reason and Save Button -->
                <div class="model-footer-row">
                    <div class="reason-input-group">
                        <input class="input-modern" name="reason" minlength="10" maxlength="500" placeholder="Mandatory reason for audit log (min 10 chars, e.g. Updated model pricing)..." required>
                    </div>

                    <button type="submit" class="btn-save-model">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                        Save Rate Card
                    </button>
                </div>
            </form>
        </div>
    @endforeach
</div>

<!-- Scheduled Generations Monitor Table -->
<div class="table-card">
    <div class="table-card-head">
        <div class="table-card-title">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#1677ff" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
            Scheduled Generation Queue
            <span style="font-size:12px;font-weight:700;color:var(--muted);margin-left:6px;">({{ $jobs->total() }} dispatched)</span>
        </div>
        <div style="font-size:12px;color:var(--muted);font-weight:600;">
            Showing page {{ $jobs->currentPage() }} of {{ $jobs->lastPage() }}
        </div>
    </div>

    @if($jobs->count() > 0)
        <div class="table-wrap">
            <table class="table-jobs">
                <thead>
                    <tr>
                        <th>Job ID</th>
                        <th>Tenant Business</th>
                        <th>Job Type</th>
                        <th>Scheduled Time</th>
                        <th>Status</th>
                        <th>Attempts</th>
                        <th>Result / Diagnostics</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($jobs as $job)
                        @php
                            $st = strtolower($job->status ?? 'scheduled');
                            $dotClass = $st === 'completed' ? 'dot-green' : ($st === 'scheduled' ? 'dot-blue' : ($st === 'processing' ? 'dot-amber' : 'dot-red'));
                            $isImgJob = str_contains(strtolower($job->job_type ?? ''), 'image');
                            $schedTime = $job->scheduled_at ? \Carbon\Carbon::parse($job->scheduled_at) : null;
                        @endphp
                        <tr>
                            <td><b>#{{ $job->id }}</b></td>
                            <td>
                                @if(!empty($job->business_public_id))
                                    <a href="{{ route('platform-admin.businesses.show', $job->business_public_id) }}" style="font-weight:700;color:var(--navy);">
                                        {{ $job->business_name ?? 'Business #' . $job->business_id }}
                                    </a>
                                @else
                                    <span style="font-weight:700;color:var(--navy);">{{ $job->business_name ?? 'Deleted Business' }}</span>
                                @endif
                            </td>
                            <td>
                                @if($isImgJob)
                                    <span class="pill-type-image">
                                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                        Image Gen
                                    </span>
                                @else
                                    <span class="pill-type-video">
                                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2" ry="2"/></svg>
                                        Video Gen
                                    </span>
                                @endif
                            </td>
                            <td>
                                @if($schedTime)
                                    <div style="font-weight:700;color:#0f172a;">{{ $schedTime->format('d M Y, H:i') }}</div>
                                    <div style="font-size:11px;color:#94a3b8;margin-top:2px;">{{ $schedTime->diffForHumans() }}</div>
                                @else
                                    <span style="color:#94a3b8;">—</span>
                                @endif
                            </td>
                            <td>
                                <span class="status-pill {{ $st }}">
                                    <span class="pulse-dot {{ $dotClass }}"></span>
                                    {{ $st }}
                                </span>
                            </td>
                            <td>
                                <span style="font-family:monospace;font-weight:700;background:#f1f5f9;padding:2px 7px;border-radius:6px;font-size:12px;">
                                    {{ (int)$job->attempts }} / 3
                                </span>
                            </td>
                            <td>
                                @if(!empty($job->error_message))
                                    <span class="ref-code-box" style="background:#fff1f2;color:#be123c;border:1px solid #fecdd3;" title="{{ $job->error_message }}">
                                        {{ $job->error_message }}
                                    </span>
                                @elseif(!empty($job->reference_id))
                                    <span class="ref-code-box" title="Ref: {{ $job->reference_id }}">
                                        {{ $job->reference_id }}
                                    </span>
                                @else
                                    <span style="color:#94a3b8;">—</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div style="padding:16px 20px;border-top:1px solid #edf1f7;">
            {{ $jobs->links() }}
        </div>
    @else
        <div style="padding:40px 20px;text-align:center;color:#64748b;font-size:13px;">
            No scheduled generation jobs in queue.
        </div>
    @endif
</div>

<script>
function filterModelCards(type, btn) {
    document.querySelectorAll('.tab-filter-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');

    const cards = document.querySelectorAll('.model-card-item');
    cards.forEach(card => {
        if (type === 'all' || card.getAttribute('data-type') === type) {
            card.style.display = 'block';
        } else {
            card.style.display = 'none';
        }
    });
}
</script>
@endsection