@extends('admin-panel.layout')
@section('title', 'AI Operations & Audit')

@section('content')
<style>
/* Modern Glass & Dashboard Variables */
:root {
    --ai-blue: #1677ff;
    --ai-indigo: #6366f1;
    --ai-cyan: #0284c7;
    --ai-emerald: #059669;
    --ai-amber: #d97706;
    --ai-rose: #e11d48;
}

.ai-ops-header {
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
    background: #eef5ff;
    color: #1677ff;
    font-size: 12px;
    font-weight: 700;
    border: 1px solid #d4e5fb;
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
.kpi-ops-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
    gap: 18px;
    margin-bottom: 24px;
}

.kpi-ops-card {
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
.kpi-ops-card:hover {
    transform: translateY(-4px);
}

.kpi-ops-card.card-requests {
    border-left: 4px solid #1677ff;
    background: linear-gradient(145deg, #ffffff 0%, #f0f7ff 100%);
}
.kpi-ops-card.card-requests:hover {
    box-shadow: 0 14px 28px rgba(22, 119, 255, 0.15);
    border-color: #1677ff;
}

.kpi-ops-card.card-tokens {
    border-left: 4px solid #6366f1;
    background: linear-gradient(145deg, #ffffff 0%, #f5f3ff 100%);
}
.kpi-ops-card.card-tokens:hover {
    box-shadow: 0 14px 28px rgba(99, 102, 241, 0.15);
    border-color: #6366f1;
}

.kpi-ops-card.card-cost {
    border-left: 4px solid #e11d48;
    background: linear-gradient(145deg, #ffffff 0%, #fff1f2 100%);
}
.kpi-ops-card.card-cost:hover {
    box-shadow: 0 14px 28px rgba(225, 29, 72, 0.15);
    border-color: #e11d48;
}

.kpi-ops-card.card-credits {
    border-left: 4px solid #d97706;
    background: linear-gradient(145deg, #ffffff 0%, #fffbeb 100%);
}
.kpi-ops-card.card-credits:hover {
    box-shadow: 0 14px 28px rgba(217, 119, 6, 0.15);
    border-color: #d97706;
}

.kpi-ops-card .card-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.kpi-ops-card .card-label {
    font-size: 13px;
    font-weight: 700;
    color: var(--navy);
    letter-spacing: 0.2px;
}
.kpi-ops-card .icon-box {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: all 0.25s ease;
}

.kpi-ops-card.card-requests .icon-box { background: #e7f1ff; color: #1677ff; }
.kpi-ops-card.card-requests:hover .icon-box { background: #1677ff; color: #fff; transform: scale(1.1) rotate(-4deg); }

.kpi-ops-card.card-tokens .icon-box { background: #eef2ff; color: #6366f1; }
.kpi-ops-card.card-tokens:hover .icon-box { background: #6366f1; color: #fff; transform: scale(1.1) rotate(4deg); }

.kpi-ops-card.card-cost .icon-box { background: #ffe4e6; color: #e11d48; }
.kpi-ops-card.card-cost:hover .icon-box { background: #e11d48; color: #fff; transform: scale(1.1) rotate(-4deg); }

.kpi-ops-card.card-credits .icon-box { background: #fef3c7; color: #d97706; }
.kpi-ops-card.card-credits:hover .icon-box { background: #d97706; color: #fff; transform: scale(1.1) rotate(4deg); }

.kpi-ops-card .kpi-val {
    font-size: 28px;
    font-weight: 850;
    color: var(--navy);
    margin: 12px 0 6px;
    line-height: 1.1;
}
.kpi-ops-card .kpi-sub {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 11px;
    font-weight: 600;
    padding: 3px 10px;
    border-radius: 12px;
    width: fit-content;
}
.kpi-ops-card.card-requests .kpi-sub { color: #0369a1; background: #e0f2fe; border: 1px solid #bae6fd; }
.kpi-ops-card.card-tokens .kpi-sub { color: #4338ca; background: #eef2ff; border: 1px solid #c7d2fe; }
.kpi-ops-card.card-cost .kpi-sub { color: #9f1239; background: #ffe4e6; border: 1px solid #fecdd3; }
.kpi-ops-card.card-credits .kpi-sub { color: #92400e; background: #fef3c7; border: 1px solid #fde68a; }

/* Filter Bar */
.filter-card {
    background: #ffffff;
    border-radius: 14px;
    padding: 16px 20px;
    border: 1px solid #e3eaf4;
    box-shadow: 0 4px 14px rgba(6, 26, 58, 0.04);
    margin-bottom: 24px;
}
.filter-form {
    display: flex;
    flex-wrap: wrap;
    gap: 12px;
    align-items: center;
}
.search-group {
    flex: 1;
    min-width: 260px;
    position: relative;
}
.search-icon {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    pointer-events: none;
}
.search-input {
    width: 100%;
    padding: 10px 14px 10px 42px;
    border-radius: 10px;
    border: 1px solid #d9e2ef;
    font-size: 13px;
    outline: none;
    transition: all 0.2s ease;
}
.search-input:focus {
    border-color: #1677ff;
    box-shadow: 0 0 0 3px rgba(22, 119, 255, 0.15);
}
.filter-select {
    padding: 10px 14px;
    border-radius: 10px;
    border: 1px solid #d9e2ef;
    background: #ffffff;
    font-size: 13px;
    font-weight: 600;
    color: var(--ink);
    cursor: pointer;
    min-width: 150px;
    transition: border-color 0.2s ease;
}
.filter-select:focus {
    border-color: #1677ff;
    outline: none;
}

/* Modern Audit Table */
.table-card {
    background: #ffffff;
    border-radius: 16px;
    border: 1px solid #e3eaf4;
    box-shadow: 0 4px 20px rgba(6, 26, 58, 0.05);
    overflow: hidden;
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

.table-audit {
    width: 100%;
    border-collapse: collapse;
}
.table-audit th {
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
.table-audit td {
    padding: 14px 16px;
    border-bottom: 1px solid #f1f5f9;
    vertical-align: middle;
    font-size: 13px;
    transition: background 0.15s ease;
}
.table-audit tbody tr:hover td {
    background: #fbfdff;
}

/* Cell Components */
.avatar-business {
    width: 32px;
    height: 32px;
    border-radius: 9px;
    background: linear-gradient(135deg, #1677ff, #0284c7);
    color: #ffffff;
    font-weight: 800;
    font-size: 13px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
    box-shadow: 0 2px 6px rgba(22, 119, 255, 0.2);
}
.business-info {
    display: flex;
    align-items: center;
    gap: 10px;
}
.business-name {
    font-weight: 700;
    color: var(--navy);
    transition: color 0.15s ease;
}
.business-name:hover {
    color: #1677ff;
}
.business-id-tag {
    font-size: 10px;
    font-family: monospace;
    color: #64748b;
    background: #f1f5f9;
    padding: 2px 6px;
    border-radius: 6px;
    display: inline-block;
    margin-top: 2px;
}

.pill-type-image {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 3px 9px;
    border-radius: 12px;
    background: #e0f2fe;
    color: #0369a1;
    font-size: 11px;
    font-weight: 700;
    border: 1px solid #bae6fd;
}
.pill-type-video {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 3px 9px;
    border-radius: 12px;
    background: #f3e8ff;
    color: #7e22ce;
    font-size: 11px;
    font-weight: 700;
    border: 1px solid #e9d5ff;
}
.model-spec {
    display: flex;
    flex-direction: column;
    gap: 2px;
}
.model-name {
    font-weight: 700;
    color: #1e293b;
    font-size: 12px;
}

.tokens-val {
    font-weight: 700;
    color: #334155;
    font-family: monospace;
}
.tokens-breakdown {
    font-size: 10px;
    color: #94a3b8;
    margin-top: 2px;
}

.pill-cost {
    display: inline-flex;
    align-items: center;
    padding: 3px 8px;
    border-radius: 8px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    font-family: monospace;
    font-size: 12px;
    font-weight: 700;
    color: #0f172a;
}
.pill-credits {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 3px 8px;
    border-radius: 8px;
    background: #fef3c7;
    border: 1px solid #fde68a;
    font-size: 12px;
    font-weight: 800;
    color: #b45309;
}

.latency-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 3px 8px;
    border-radius: 8px;
    font-size: 11px;
    font-weight: 700;
    font-family: monospace;
}
.latency-fast {
    background: #ecfdf5;
    color: #047857;
    border: 1px solid #a7f3d0;
}
.latency-normal {
    background: #f0f9ff;
    color: #0369a1;
    border: 1px solid #bae6fd;
}
.latency-slow {
    background: #fffbeb;
    color: #b45309;
    border: 1px solid #fde68a;
}

/* Status Badges */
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
.status-pill.processing, .status-pill.pending {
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
.pulse-dot.dot-red {
    background-color: #ef4444;
    box-shadow: 0 0 0 0 rgba(239, 68, 68, 0.7);
    animation: pulse-ring 2s infinite;
}
.pulse-dot.dot-amber {
    background-color: #f59e0b;
    box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.7);
    animation: pulse-ring 2s infinite;
}
@keyframes pulse-ring {
    0% { transform: scale(0.95); box-shadow: 0 0 0 0 currentColor; }
    70% { transform: scale(1.1); box-shadow: 0 0 0 5px transparent; }
    100% { transform: scale(0.95); box-shadow: 0 0 0 0 transparent; }
}

/* Action Buttons */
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

.btn-action-info {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid #e2e8f0;
    background: #f8fafc;
    color: #64748b;
    cursor: pointer;
    transition: all 0.2s ease;
}
.btn-action-info:hover {
    background: #0f172a;
    color: #ffffff;
    border-color: #0f172a;
    transform: translateY(-2px);
}

/* Empty State */
.empty-state-wrap {
    padding: 60px 20px;
    text-align: center;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
}
.empty-state-icon {
    width: 64px;
    height: 64px;
    border-radius: 20px;
    background: #f0f6ff;
    color: #1677ff;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 16px;
}
.empty-title {
    font-size: 16px;
    font-weight: 800;
    color: var(--navy);
    margin-bottom: 6px;
}
.empty-text {
    font-size: 13px;
    color: #64748b;
    max-width: 400px;
    margin-bottom: 18px;
}

/* Audit Modal */
.modal-backdrop {
    display: none;
    position: fixed;
    inset: 0;
    background: rgba(15, 23, 42, 0.7);
    backdrop-filter: blur(4px);
    z-index: 9999;
    align-items: center;
    justify-content: center;
    padding: 20px;
    opacity: 0;
    transition: opacity 0.2s ease;
}
.modal-backdrop.open {
    display: flex;
    opacity: 1;
}
.modal-box {
    background: #ffffff;
    border-radius: 16px;
    max-width: 640px;
    width: 100%;
    overflow: hidden;
    box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.35);
    transform: scale(0.96);
    transition: transform 0.2s ease;
}
.modal-backdrop.open .modal-box {
    transform: scale(1);
}
.modal-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 16px 22px;
    border-bottom: 1px solid #edf1f7;
    background: #fafcff;
}
.modal-head-title {
    font-size: 16px;
    font-weight: 800;
    color: var(--navy);
    display: flex;
    align-items: center;
    gap: 8px;
}
.modal-close-btn {
    background: #f1f5f9;
    border: none;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    font-size: 18px;
    color: #64748b;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.15s ease;
}
.modal-close-btn:hover {
    background: #fee2e2;
    color: #dc2626;
}
.modal-body {
    padding: 22px;
    max-height: 75vh;
    overflow-y: auto;
}
.audit-info-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 14px;
    margin-bottom: 18px;
}
.audit-info-item {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 12px 14px;
}
.audit-info-label {
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 4px;
}
.audit-info-val {
    font-size: 14px;
    font-weight: 800;
    color: var(--navy);
}
.audit-error-box {
    background: #fff1f2;
    border: 1px solid #fecdd3;
    border-radius: 10px;
    padding: 14px;
    margin-top: 14px;
}
.audit-error-title {
    font-size: 12px;
    font-weight: 800;
    color: #be123c;
    margin-bottom: 6px;
    display: flex;
    align-items: center;
    gap: 6px;
}
.audit-error-content {
    font-size: 12px;
    color: #881337;
    font-family: monospace;
    white-space: pre-wrap;
    word-break: break-word;
}
</style>

<!-- Header Section -->
<div class="ai-ops-header">
    <div>
        <div class="page-badge-pill">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
            Operations & AI Governance
        </div>
        <h1 class="title" style="display:flex;align-items:center;gap:10px;">
            AI Operations & Provider Audits
        </h1>
        <div class="subtitle">Real-time provider dispatch metrics, token consumption, vendor cost accounting, and platform credit burn logs.</div>
    </div>
    <div class="header-actions">
        <a href="{{ route('platform-admin.ai-requests.index') }}" class="btn-nav-action primary" title="View Full AI Requests Hub">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
            AI Requests Hub
        </a>
        <a href="{{ route('platform-admin.generation-control') }}" class="btn-nav-action secondary" title="Configure Generation Models">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-2 2 2 2 0 0 1-2-2v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1-2-2 2 2 0 0 1 2-2h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 2-2 2 2 0 0 1 2 2v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 2 2 2 2 0 0 1-2 2h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
            Model Controls
        </a>
        <a href="{{ route('platform-admin.credits') }}" class="btn-nav-action secondary" title="Inspect Tenant Wallets">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"/><line x1="1" y1="10" x2="23" y2="10"/></svg>
            Credit Wallets
        </a>
    </div>
</div>

<!-- KPI Cards -->
<div class="kpi-ops-grid">
    <!-- Total Requests -->
    <div class="kpi-ops-card card-requests">
        <div class="card-head">
            <span class="card-label">Total AI Requests</span>
            <div class="icon-box">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
            </div>
        </div>
        <div class="kpi-val">{{ number_format($summary['requests']) }}</div>
        <div>
            <span class="kpi-sub">
                <span class="pulse-dot dot-green"></span>
                {{ number_format($summary['completed']) }} Completed
                @if($summary['requests'] > 0)
                    ({{ round(($summary['completed'] / $summary['requests']) * 100, 1) }}%)
                @endif
            </span>
        </div>
    </div>

    <!-- Total Tokens -->
    <div class="kpi-ops-card card-tokens">
        <div class="card-head">
            <span class="card-label">Total Tokens Processed</span>
            <div class="icon-box">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7V4h16v3M9 20h6M12 4v16"/></svg>
            </div>
        </div>
        <div class="kpi-val">{{ number_format($summary['tokens']) }}</div>
        <div>
            <span class="kpi-sub">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>
                Prompt + Completion
            </span>
        </div>
    </div>

    <!-- Provider Cost -->
    <div class="kpi-ops-card card-cost">
        <div class="card-head">
            <span class="card-label">Upstream Vendor Cost</span>
            <div class="icon-box">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
            </div>
        </div>
        <div class="kpi-val">₹{{ number_format($summary['cost_minor']/100, 2) }}</div>
        <div>
            <span class="kpi-sub">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                Direct Provider Invoicing
            </span>
        </div>
    </div>

    <!-- Platform Credits -->
    <div class="kpi-ops-card card-credits">
        <div class="card-head">
            <span class="card-label">Credits Charged</span>
            <div class="icon-box">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M16 8h-6a2 2 0 1 0 0 4h4a2 2 0 1 1 0 4H8"/><line x1="12" y1="6" x2="12" y2="8"/><line x1="12" y1="16" x2="12" y2="18"/></svg>
            </div>
        </div>
        <div class="kpi-val">{{ number_format($summary['credits']) }}</div>
        <div>
            <span class="kpi-sub">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
                by AI runs, of {{ number_format($summary['credits_used_everywhere']) }} used from all wallets
            </span>
        </div>
    </div>
</div>

<!-- Search & Filters Bar -->
<div class="filter-card">
    <form method="GET" action="{{ route('platform-admin.ai') }}" class="filter-form">
        <div class="search-group">
            <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" name="q" value="{{ $q ?? '' }}" placeholder="Search business, model name, generation type or public ID..." class="search-input">
        </div>

        <select name="type" class="filter-select">
            <option value="">All Media Types</option>
            <option value="image" {{ ($type ?? '') === 'image' ? 'selected' : '' }}>Images</option>
            <option value="video" {{ ($type ?? '') === 'video' ? 'selected' : '' }}>Videos</option>
            <option value="whatsapp" {{ ($type ?? '') === 'whatsapp' ? 'selected' : '' }}>WhatsApp replies</option>
            <option value="training" {{ ($type ?? '') === 'training' ? 'selected' : '' }}>Training</option>
        </select>

        <select name="status" class="filter-select">
            <option value="">All Statuses</option>
            <option value="completed" {{ ($status ?? '') === 'completed' ? 'selected' : '' }}>Completed</option>
            <option value="processing" {{ ($status ?? '') === 'processing' ? 'selected' : '' }}>Processing</option>
            <option value="failed" {{ ($status ?? '') === 'failed' ? 'selected' : '' }}>Failed</option>
        </select>

        <button type="submit" class="btn" style="display:inline-flex;align-items:center;gap:6px;">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
            Filter
        </button>

        @if(!empty($q) || !empty($status) || !empty($type))
            <a href="{{ route('platform-admin.ai') }}" class="btn secondary" style="display:inline-flex;align-items:center;gap:6px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                Clear
            </a>
        @endif
    </form>
</div>

<!-- Audits Table Card -->
<div class="table-card">
    <div class="table-card-head">
        <div class="table-card-title">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#1677ff" stroke-width="2.5"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
            Provider Dispatch Log
            <span style="font-size:12px;font-weight:700;color:var(--muted);margin-left:6px;">({{ $audits->total() }} records)</span>
        </div>
        <div style="font-size:12px;color:var(--muted);font-weight:600;">
            Showing page {{ $audits->currentPage() }} of {{ $audits->lastPage() }}
        </div>
    </div>

    @if($audits->count() > 0)
        <div class="table-wrap">
            <table class="table-audit">
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>Tenant Business</th>
                        <th>Type & Model</th>
                        <th>Tokens</th>
                        <th>Provider Cost</th>
                        <th>Credits</th>
                        <th>Latency</th>
                        <th>Status</th>
                        <th style="text-align:right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($audits as $a)
                        @php
                            $reqTime = $a->requested_at ? \Carbon\Carbon::parse($a->requested_at)->timezone('Asia/Kolkata') : null;
                            $isImg = str_contains(strtolower($a->generation_type ?? ''), 'image') || strtolower($a->model_type ?? '') === 'image';
                            $bizInitial = strtoupper(substr($a->business_name ?? 'B', 0, 1));
                            $durationSec = ($a->duration_ms ?? 0) / 1000;
                        @endphp
                        <tr>
                            <!-- Time -->
                            <td>
                                @if($reqTime)
                                    <div style="font-weight:700;color:#0f172a;white-space:nowrap;">{{ $reqTime->format('d M, H:i:s') }}</div>
                                    <div style="font-size:11px;color:#94a3b8;margin-top:2px;">{{ $reqTime->diffForHumans() }}</div>
                                @else
                                    <span style="color:#94a3b8;">—</span>
                                @endif
                            </td>

                            <!-- Business -->
                            <td>
                                <div class="business-info">
                                    <div class="avatar-business">{{ $bizInitial }}</div>
                                    <div>
                                        @if(!empty($a->business_public_id))
                                            <a href="{{ route('platform-admin.businesses.show', $a->business_public_id) }}" class="business-name">
                                                {{ $a->business_name ?? 'Unnamed Business' }}
                                            </a>
                                        @else
                                            <span class="business-name">{{ $a->business_name ?? 'Platform Global' }}</span>
                                        @endif
                                        <div class="business-id-tag">{{ $a->business_public_id ?? 'ID: ' . ($a->business_id ?? '—') }}</div>
                                    </div>
                                </div>
                            </td>

                            <!-- Type & Model -->
                            <td>
                                <div class="model-spec">
                                    <div>
                                        @if($isImg)
                                            <span class="pill-type-image">
                                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                                                Image
                                            </span>
                                        @elseif(! str_contains(strtolower($a->generation_type ?? ''), 'video') && strtolower($a->model_type ?? '') !== 'video')
                                            <span class="pill-type-image">{{ ucfirst(str_replace('_', ' ', $a->generation_type ?? 'AI')) }}</span>
                                        @else
                                            <span class="pill-type-video">
                                                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2" ry="2"/></svg>
                                                Video
                                            </span>
                                        @endif
                                    </div>
                                    <div class="model-name">{{ $a->model_name ?? $a->generation_type ?? 'Standard Engine' }}</div>
                                </div>
                            </td>

                            <!-- Tokens -->
                            <td>
                                <div class="tokens-val">{{ number_format($a->total_tokens ?? 0) }}</div>
                                @if(($a->prompt_tokens ?? 0) > 0 || ($a->completion_tokens ?? 0) > 0)
                                    <div class="tokens-breakdown">
                                        P: {{ number_format($a->prompt_tokens ?? 0) }} · C: {{ number_format($a->completion_tokens ?? 0) }}
                                    </div>
                                @endif
                            </td>

                            <!-- Provider Cost -->
                            <td>
                                <span class="pill-cost">
                                    {{ $a->provider_currency ?? 'INR' }} {{ number_format(($a->provider_cost_minor ?? 0)/100, 2) }}
                                </span>
                            </td>

                            <!-- Credits Charged -->
                            <td>
                                <span class="pill-credits">
                                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><polygon points="12 6 12 12 16 14"/></svg>
                                    {{ number_format($a->credits_charged ?? 0) }} cr
                                </span>
                            </td>

                            <!-- Latency -->
                            <td>
                                @if(($a->duration_ms ?? 0) > 0)
                                    @php
                                        $latClass = $a->duration_ms < 3000 ? 'latency-fast' : ($a->duration_ms < 15000 ? 'latency-normal' : 'latency-slow');
                                    @endphp
                                    <span class="latency-badge {{ $latClass }}">
                                        <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
                                        {{ number_format($a->duration_ms) }} ms
                                    </span>
                                @else
                                    <span style="color:#94a3b8;">—</span>
                                @endif
                            </td>

                            <!-- Status -->
                            <td>
                                @php
                                    $st = strtolower($a->status ?? 'pending');
                                    $dotClass = $st === 'completed' ? 'dot-green' : ($st === 'failed' ? 'dot-red' : 'dot-amber');
                                @endphp
                                <span class="status-pill {{ $st }}">
                                    <span class="pulse-dot {{ $dotClass }}"></span>
                                    {{ $st }}
                                </span>
                            </td>

                            <!-- Actions -->
                            <td style="text-align:right;">
                                <div style="display:inline-flex;align-items:center;gap:6px;">
                                    @if(!empty($a->ai_public_id))
                                        <a href="{{ route('platform-admin.ai-requests.show', $a->ai_public_id) }}" class="btn-action-view" title="Open AI Generation Detail Page">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                        </a>
                                    @endif

                                    <button type="button" class="btn-action-info" title="Inspect Full Audit Metadata"
                                        onclick="openAuditModal({
                                            id: {{ $a->id }},
                                            business: '{{ addslashes($a->business_name ?? 'Platform Global') }}',
                                            type: '{{ addslashes($a->generation_type ?? '') }}',
                                            model: '{{ addslashes($a->model_name ?? '') }}',
                                            tokens: '{{ number_format($a->total_tokens ?? 0) }}',
                                            promptTokens: '{{ number_format($a->prompt_tokens ?? 0) }}',
                                            completionTokens: '{{ number_format($a->completion_tokens ?? 0) }}',
                                            cost: '{{ $a->provider_currency ?? 'INR' }} {{ number_format(($a->provider_cost_minor ?? 0)/100, 2) }}',
                                            credits: '{{ number_format($a->credits_charged ?? 0) }}',
                                            duration: '{{ number_format($a->duration_ms ?? 0) }} ms',
                                            status: '{{ addslashes($a->status ?? 'unknown') }}',
                                            requestedAt: '{{ $reqTime ? $reqTime->format('d M Y, H:i:s T') : '—' }}',
                                            error: '{{ addslashes($a->error_message ?? '') }}'
                                        })">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div style="padding:16px 20px;border-top:1px solid #edf1f7;">
            {{ $audits->links() }}
        </div>
    @else
        <div class="empty-state-wrap">
            <div class="empty-state-icon">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            </div>
            <div class="empty-title">No AI Operations Found</div>
            <div class="empty-text">No provider dispatch logs match your query or filter parameters. Try clearing the filters to view all audit entries.</div>
            <a href="{{ route('platform-admin.ai') }}" class="btn secondary">Reset Filters</a>
        </div>
    @endif
</div>

<!-- Audit Metadata Modal -->
<div id="auditDetailModal" class="modal-backdrop" onclick="closeAuditModal(event)">
    <div class="modal-box" onclick="event.stopPropagation()">
        <div class="modal-head">
            <div class="modal-head-title">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#1677ff" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                Audit Log #<span id="modalAuditId"></span>
            </div>
            <button type="button" class="modal-close-btn" onclick="closeAuditModal()">&times;</button>
        </div>
        <div class="modal-body">
            <div class="audit-info-grid">
                <div class="audit-info-item">
                    <div class="audit-info-label">Tenant Business</div>
                    <div class="audit-info-val" id="modalAuditBiz"></div>
                </div>
                <div class="audit-info-item">
                    <div class="audit-info-label">Dispatch Status</div>
                    <div class="audit-info-val" id="modalAuditStatus"></div>
                </div>
                <div class="audit-info-item">
                    <div class="audit-info-label">Generation Type & Model</div>
                    <div class="audit-info-val" id="modalAuditModel"></div>
                </div>
                <div class="audit-info-item">
                    <div class="audit-info-label">Execution Latency</div>
                    <div class="audit-info-val" id="modalAuditDuration"></div>
                </div>
                <div class="audit-info-item">
                    <div class="audit-info-label">Tokens Breakdown</div>
                    <div class="audit-info-val" id="modalAuditTokens"></div>
                </div>
                <div class="audit-info-item">
                    <div class="audit-info-label">Upstream Cost</div>
                    <div class="audit-info-val" id="modalAuditCost"></div>
                </div>
                <div class="audit-info-item">
                    <div class="audit-info-label">Credits Deducted</div>
                    <div class="audit-info-val" id="modalAuditCredits"></div>
                </div>
                <div class="audit-info-item">
                    <div class="audit-info-label">Requested At</div>
                    <div class="audit-info-val" id="modalAuditTime"></div>
                </div>
            </div>

            <div id="modalAuditErrorBox" class="audit-error-box" style="display:none;">
                <div class="audit-error-title">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/></svg>
                    Failure Diagnostics / Upstream Error
                </div>
                <div class="audit-error-content" id="modalAuditError"></div>
            </div>
        </div>
    </div>
</div>

<script>
function openAuditModal(data) {
    document.getElementById('modalAuditId').innerText = data.id;
    document.getElementById('modalAuditBiz').innerText = data.business;
    document.getElementById('modalAuditStatus').innerText = data.status.toUpperCase();
    document.getElementById('modalAuditModel').innerText = (data.model || 'Standard') + ' (' + data.type + ')';
    document.getElementById('modalAuditDuration').innerText = data.duration;
    document.getElementById('modalAuditTokens').innerText = data.tokens + ' (Prompt: ' + data.promptTokens + ' / Compl: ' + data.completionTokens + ')';
    document.getElementById('modalAuditCost').innerText = data.cost;
    document.getElementById('modalAuditCredits').innerText = data.credits + ' Credits';
    document.getElementById('modalAuditTime').innerText = data.requestedAt;

    const errBox = document.getElementById('modalAuditErrorBox');
    if (data.error && data.error.trim() !== '') {
        document.getElementById('modalAuditError').innerText = data.error;
        errBox.style.display = 'block';
    } else {
        errBox.style.display = 'none';
    }

    const modal = document.getElementById('auditDetailModal');
    modal.classList.add('open');
}

function closeAuditModal(e) {
    if (e && e.target && e.target.id !== 'auditDetailModal' && !e.target.classList.contains('modal-close-btn')) {
        return;
    }
    const modal = document.getElementById('auditDetailModal');
    modal.classList.remove('open');
}

document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        const modal = document.getElementById('auditDetailModal');
        if (modal) modal.classList.remove('open');
    }
});
</script>
@endsection
