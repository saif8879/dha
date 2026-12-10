@extends('admin-panel.layout')
@section('title', 'Leads Management & CRM')

@section('content')
<style>
/* Modern Glass & Dashboard Variables */
:root {
    --crm-blue: #1677ff;
    --crm-indigo: #6366f1;
    --crm-purple: #7c3aed;
    --crm-emerald: #059669;
    --crm-amber: #d97706;
    --crm-rose: #e11d48;
}

.leads-hub-header {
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

/* KPI Cards Grid (Clickable) */
.kpi-crm-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
    gap: 16px;
    margin-bottom: 24px;
}

.kpi-crm-card {
    position: relative;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    padding: 18px 20px;
    border-radius: 16px;
    background: #ffffff;
    border: 1px solid #e3eaf4;
    box-shadow: 0 4px 18px rgba(6, 26, 58, 0.04);
    text-decoration: none;
    cursor: pointer;
    transition: all 0.28s cubic-bezier(0.4, 0, 0.2, 1);
}
.kpi-crm-card:hover {
    transform: translateY(-4px);
}

.kpi-crm-card.card-leads {
    border-left: 4px solid #1677ff;
    background: linear-gradient(145deg, #ffffff 0%, #eff6ff 100%);
}
.kpi-crm-card.card-leads:hover, .kpi-crm-card.card-leads.active-card {
    box-shadow: 0 12px 26px rgba(22, 119, 255, 0.16);
    border-color: #1677ff;
}

.kpi-crm-card.card-followups {
    border-left: 4px solid #d97706;
    background: linear-gradient(145deg, #ffffff 0%, #fffbeb 100%);
}
.kpi-crm-card.card-followups:hover, .kpi-crm-card.card-followups.active-card {
    box-shadow: 0 12px 26px rgba(217, 119, 6, 0.16);
    border-color: #d97706;
}

.kpi-crm-card.card-pipelines {
    border-left: 4px solid #059669;
    background: linear-gradient(145deg, #ffffff 0%, #ecfdf5 100%);
}
.kpi-crm-card.card-pipelines:hover, .kpi-crm-card.card-pipelines.active-card {
    box-shadow: 0 12px 26px rgba(5, 150, 105, 0.16);
    border-color: #059669;
}

.kpi-crm-card.card-activities {
    border-left: 4px solid #6366f1;
    background: linear-gradient(145deg, #ffffff 0%, #f5f3ff 100%);
}
.kpi-crm-card.card-activities:hover, .kpi-crm-card.card-activities.active-card {
    box-shadow: 0 12px 26px rgba(99, 102, 241, 0.16);
    border-color: #6366f1;
}

.kpi-crm-card.card-assignments {
    border-left: 4px solid #7c3aed;
    background: linear-gradient(145deg, #ffffff 0%, #faf5ff 100%);
}
.kpi-crm-card.card-assignments:hover, .kpi-crm-card.card-assignments.active-card {
    box-shadow: 0 12px 26px rgba(124, 58, 237, 0.16);
    border-color: #7c3aed;
}

.kpi-crm-card .card-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.kpi-crm-card .card-label {
    font-size: 13px;
    font-weight: 700;
    color: var(--navy);
    letter-spacing: 0.2px;
}
.kpi-crm-card .icon-box {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: all 0.25s ease;
}

.kpi-crm-card.card-leads .icon-box { background: #dbeafe; color: #1677ff; }
.kpi-crm-card.card-leads:hover .icon-box { background: #1677ff; color: #fff; transform: scale(1.1) rotate(-4deg); }

.kpi-crm-card.card-followups .icon-box { background: #fef3c7; color: #d97706; }
.kpi-crm-card.card-followups:hover .icon-box { background: #d97706; color: #fff; transform: scale(1.1) rotate(4deg); }

.kpi-crm-card.card-pipelines .icon-box { background: #d1fae5; color: #059669; }
.kpi-crm-card.card-pipelines:hover .icon-box { background: #059669; color: #fff; transform: scale(1.1) rotate(-4deg); }

.kpi-crm-card.card-activities .icon-box { background: #e0e7ff; color: #6366f1; }
.kpi-crm-card.card-activities:hover .icon-box { background: #6366f1; color: #fff; transform: scale(1.1) rotate(4deg); }

.kpi-crm-card.card-assignments .icon-box { background: #ede9fe; color: #7c3aed; }
.kpi-crm-card.card-assignments:hover .icon-box { background: #7c3aed; color: #fff; transform: scale(1.1) rotate(-4deg); }

.kpi-crm-card .kpi-val {
    font-size: 26px;
    font-weight: 850;
    color: var(--navy);
    margin: 10px 0 6px;
    line-height: 1.1;
}
.kpi-crm-card .kpi-sub {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 11px;
    font-weight: 600;
    padding: 2px 9px;
    border-radius: 12px;
    width: fit-content;
}
.kpi-crm-card.card-leads .kpi-sub { color: #0369a1; background: #e0f2fe; border: 1px solid #bae6fd; }
.kpi-crm-card.card-followups .kpi-sub { color: #92400e; background: #fef3c7; border: 1px solid #fde68a; }
.kpi-crm-card.card-pipelines .kpi-sub { color: #065f46; background: #d1fae5; border: 1px solid #a7f3d0; }
.kpi-crm-card.card-activities .kpi-sub { color: #4338ca; background: #eef2ff; border: 1px solid #c7d2fe; }
.kpi-crm-card.card-assignments .kpi-sub { color: #5b21b6; background: #ede9fe; border: 1px solid #ddd6fe; }

/* Modern Segmented Capsule Tabs */
.crm-tabs-strip {
    display: inline-flex;
    background: #e9eff7;
    padding: 5px;
    border-radius: 14px;
    gap: 6px;
    margin-bottom: 22px;
    flex-wrap: wrap;
}
.tab-link-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 9px 18px;
    font-size: 13px;
    font-weight: 700;
    color: #64748b;
    background: transparent;
    text-decoration: none;
    border-radius: 10px;
    transition: all 0.2s ease;
}
.tab-link-btn:hover {
    color: var(--navy);
    background: rgba(255, 255, 255, 0.6);
}
.tab-link-btn.active {
    color: var(--navy);
    background: #ffffff;
    font-weight: 800;
    box-shadow: 0 2px 8px rgba(6, 26, 58, 0.08);
}
.tab-badge {
    padding: 2px 8px;
    border-radius: 10px;
    font-size: 11px;
    font-weight: 800;
    background: #dde5f0;
    color: #475569;
}
.tab-link-btn.active .tab-badge {
    background: #eff6ff;
    color: #1677ff;
}

/* Filter Card */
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

/* Modern Data Tables */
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

.table-modern {
    width: 100%;
    border-collapse: collapse;
}
.table-modern th {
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
.table-modern td {
    padding: 14px 16px;
    border-bottom: 1px solid #f1f5f9;
    vertical-align: middle;
    font-size: 13px;
    transition: background 0.15s ease;
}
.table-modern tbody tr:hover td {
    background: #fbfdff;
}

/* Avatar Components */
.avatar-lead {
    width: 34px;
    height: 34px;
    border-radius: 10px;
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
.lead-info-wrap {
    display: flex;
    align-items: center;
    gap: 12px;
}
.lead-name-link {
    font-weight: 750;
    color: var(--navy);
    text-decoration: none;
    transition: color 0.15s ease;
}
.lead-name-link:hover {
    color: #1677ff;
}
.lead-sub-meta {
    font-size: 11px;
    color: #64748b;
    margin-top: 2px;
    display: flex;
    align-items: center;
    gap: 6px;
}

/* Badges & Status */
.badge-stage {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 3px 10px;
    border-radius: 12px;
    font-size: 11px;
    font-weight: 750;
    background: #f1f5f9;
    color: #334155;
}
.temp-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 3px 8px;
    border-radius: 10px;
    font-size: 11px;
    font-weight: 800;
    text-transform: uppercase;
}
.temp-hot { background: #fee2e2; color: #dc2626; border: 1px solid #fecaca; }
.temp-warm { background: #ffedd5; color: #ea580c; border: 1px solid #fed7aa; }
.temp-cold { background: #e0f2fe; color: #0284c7; border: 1px solid #bae6fd; }

.priority-pill {
    font-size: 10px;
    font-weight: 800;
    padding: 2px 7px;
    border-radius: 6px;
    text-transform: uppercase;
}
.priority-URGENT { background: #fee2e2; color: #991b1b; }
.priority-HIGH { background: #ffedd5; color: #9a3412; }
.priority-NORMAL { background: #f1f5f9; color: #475569; }
.priority-LOW { background: #f8fafc; color: #64748b; }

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
.status-pill.completed, .status-pill.converted, .status-pill.active {
    background: #ecfdf5;
    color: #065f46;
    border: 1px solid #a7f3d0;
}
.status-pill.failed, .status-pill.lost, .status-pill.cancelled {
    background: #fef2f2;
    color: #991b1b;
    border: 1px solid #fecaca;
}
.status-pill.pending, .status-pill.scheduled {
    background: #fffbeb;
    color: #92400e;
    border: 1px solid #fde68a;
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

/* Follow-up Type Pills */
.pill-followup-type {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 3px 9px;
    border-radius: 10px;
    font-size: 11px;
    font-weight: 750;
    text-transform: capitalize;
}
.pill-followup-type.call { background: #eff6ff; color: #1d4ed8; }
.pill-followup-type.whatsapp { background: #ecfdf5; color: #047857; }
.pill-followup-type.meeting { background: #faf5ff; color: #7e22ce; }
.pill-followup-type.email { background: #fefce8; color: #854d0e; }

/* Pipeline Studio Cards */
.pipeline-studio-card {
    background: #ffffff;
    border-radius: 16px;
    border: 1px solid #e3eaf4;
    box-shadow: 0 4px 16px rgba(6, 26, 58, 0.04);
    margin-bottom: 20px;
    overflow: hidden;
    transition: all 0.25s ease;
}
.pipeline-studio-card:hover {
    border-color: #cbd5e1;
    box-shadow: 0 10px 25px rgba(6, 26, 58, 0.08);
}
.pipeline-card-head {
    padding: 16px 20px;
    background: #fafcff;
    border-bottom: 1px solid #edf1f7;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
}
.pipeline-stages-flow {
    padding: 20px;
    display: flex;
    gap: 12px;
    overflow-x: auto;
}
.stage-flow-step {
    flex: 1;
    min-width: 140px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 14px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    transition: all 0.2s ease;
}
.stage-flow-step:hover {
    background: #ffffff;
    border-color: #1677ff;
    box-shadow: 0 4px 12px rgba(22, 119, 255, 0.12);
}
</style>

<!-- Header Section -->
<div class="leads-hub-header">
    <div>
        <div class="page-badge-pill">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
            Tenant CRM & Sales Operations
        </div>
        <h1 class="title" style="display:flex;align-items:center;gap:10px;">
            Leads Management & CRM Hub
        </h1>
        <div class="subtitle">Platform-wide multi-tenant leads repository, automated pipelines, stage velocity, agent routing, scheduled follow-ups, and audit trails.</div>
    </div>
    <div class="header-actions">
        <a href="{{ route('platform-admin.whatsapp.index') }}" class="btn-nav-action secondary" title="Connected WhatsApp Accounts">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
            WhatsApp Accounts
        </a>
        <a href="{{ route('platform-admin.ai-requests.index') }}" class="btn-nav-action secondary" title="AI Requests Hub">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
            AI Generations
        </a>
    </div>
</div>

<!-- 5 Clickable KPI Metric Cards -->
<div class="kpi-crm-grid">
    <!-- Total Leads -->
    <a href="{{ route('platform-admin.leads.index', ['tab' => 'leads']) }}" class="kpi-crm-card card-leads {{ $tab === 'leads' ? 'active-card' : '' }}" title="Click to view all Leads">
        <div class="card-head">
            <span class="card-label">Total Leads</span>
            <div class="icon-box">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle></svg>
            </div>
        </div>
        <div class="kpi-val">{{ number_format($stats['total']) }}</div>
        <div>
            <span class="kpi-sub">
                <span class="pulse-dot dot-green"></span>
                {{ number_format($stats['active']) }} Active · {{ number_format($stats['converted']) }} Won
            </span>
        </div>
    </a>

    <!-- Lead Followups -->
    <a href="{{ route('platform-admin.leads.index', ['tab' => 'followups']) }}" class="kpi-crm-card card-followups {{ $tab === 'followups' ? 'active-card' : '' }}" title="Click to view Follow-ups & Schedules">
        <div class="card-head">
            <span class="card-label">Lead Follow-ups</span>
            <div class="icon-box">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
            </div>
        </div>
        <div class="kpi-val">{{ number_format($stats['followups_total']) }}</div>
        <div>
            <span class="kpi-sub">
                <span class="pulse-dot dot-amber"></span>
                {{ number_format($stats['followups_pending']) }} Pending Tasks
            </span>
        </div>
    </a>

    <!-- Pipelines & Stages -->
    <a href="{{ route('platform-admin.leads.index', ['tab' => 'pipelines']) }}" class="kpi-crm-card card-pipelines {{ $tab === 'pipelines' ? 'active-card' : '' }}" title="Click to view Pipelines with Stages">
        <div class="card-head">
            <span class="card-label">Pipelines & Stages</span>
            <div class="icon-box">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
            </div>
        </div>
        <div class="kpi-val">{{ number_format($stats['pipelines_total']) }}</div>
        <div>
            <span class="kpi-sub">
                {{ number_format($stats['stages_total']) }} Configured Stages
            </span>
        </div>
    </a>

    <!-- Activities Stream -->
    <a href="{{ route('platform-admin.leads.index', ['tab' => 'activities']) }}" class="kpi-crm-card card-activities {{ $tab === 'activities' ? 'active-card' : '' }}" title="Click to view Lead Activities Timeline">
        <div class="card-head">
            <span class="card-label">Activity Audit Logs</span>
            <div class="icon-box">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline></svg>
            </div>
        </div>
        <div class="kpi-val">{{ number_format($stats['activities_total']) }}</div>
        <div>
            <span class="kpi-sub">
                Chronological Events
            </span>
        </div>
    </a>

    <!-- Lead Assignments -->
    <a href="{{ route('platform-admin.leads.index', ['tab' => 'assignments']) }}" class="kpi-crm-card card-assignments {{ $tab === 'assignments' ? 'active-card' : '' }}" title="Click to view Lead Assignments">
        <div class="card-head">
            <span class="card-label">Lead Assignments</span>
            <div class="icon-box">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="8.5" cy="7" r="4"></circle><line x1="20" y1="8" x2="20" y2="14"></line><line x1="23" y1="11" x2="17" y2="11"></line></svg>
            </div>
        </div>
        <div class="kpi-val">{{ number_format($stats['assignments_total']) }}</div>
        <div>
            <span class="kpi-sub">
                Agent Transfers Logged
            </span>
        </div>
    </a>
</div>

<!-- Modern Segmented Capsule Tabs -->
<div>
    <div class="crm-tabs-strip">
        <a href="{{ route('platform-admin.leads.index', ['tab' => 'leads']) }}" class="tab-link-btn {{ $tab === 'leads' ? 'active' : '' }}">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle></svg>
            All Leads <span class="tab-badge">{{ number_format($stats['total']) }}</span>
        </a>
        <a href="{{ route('platform-admin.leads.index', ['tab' => 'followups']) }}" class="tab-link-btn {{ $tab === 'followups' ? 'active' : '' }}">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
            Follow-ups & Schedules <span class="tab-badge">{{ number_format($stats['followups_total']) }}</span>
        </a>
        <a href="{{ route('platform-admin.leads.index', ['tab' => 'pipelines']) }}" class="tab-link-btn {{ $tab === 'pipelines' ? 'active' : '' }}">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
            Pipelines with Stages <span class="tab-badge">{{ number_format($stats['pipelines_total']) }}</span>
        </a>
        <a href="{{ route('platform-admin.leads.index', ['tab' => 'activities']) }}" class="tab-link-btn {{ $tab === 'activities' ? 'active' : '' }}">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline></svg>
            Lead Activities <span class="tab-badge">{{ number_format($stats['activities_total']) }}</span>
        </a>
        <a href="{{ route('platform-admin.leads.index', ['tab' => 'assignments']) }}" class="tab-link-btn {{ $tab === 'assignments' ? 'active' : '' }}">
            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="8.5" cy="7" r="4"></circle><line x1="20" y1="8" x2="20" y2="14"></line><line x1="23" y1="11" x2="17" y2="11"></line></svg>
            Lead Assignments <span class="tab-badge">{{ number_format($stats['assignments_total']) }}</span>
        </a>
    </div>
</div>

<!-- TAB 1: ALL LEADS DIRECTORY -->
@if($tab === 'leads')
    <!-- Search & Filters -->
    <div class="filter-card">
        <form method="GET" action="{{ route('platform-admin.leads.index') }}" class="filter-form">
            <input type="hidden" name="tab" value="leads">
            <div class="search-group">
                <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" name="q" value="{{ $q ?? '' }}" placeholder="Search lead name, phone, email, business, or public ID..." class="search-input">
            </div>

            <select name="status" class="filter-select">
                <option value="">All Statuses</option>
                <option value="active" {{ ($status ?? '') === 'active' ? 'selected' : '' }}>Active Pipeline</option>
                <option value="converted" {{ ($status ?? '') === 'converted' ? 'selected' : '' }}>Converted (Won)</option>
                <option value="lost" {{ ($status ?? '') === 'lost' ? 'selected' : '' }}>Lost</option>
            </select>

            <select name="priority" class="filter-select">
                <option value="">All Priorities</option>
                <option value="URGENT" {{ ($priority ?? '') === 'URGENT' ? 'selected' : '' }}>Urgent</option>
                <option value="HIGH" {{ ($priority ?? '') === 'HIGH' ? 'selected' : '' }}>High</option>
                <option value="NORMAL" {{ ($priority ?? '') === 'NORMAL' ? 'selected' : '' }}>Normal</option>
                <option value="LOW" {{ ($priority ?? '') === 'LOW' ? 'selected' : '' }}>Low</option>
            </select>

            <button type="submit" class="btn" style="display:inline-flex;align-items:center;gap:6px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                Filter
            </button>

            @if(!empty($q) || !empty($status) || !empty($priority))
                <a href="{{ route('platform-admin.leads.index', ['tab' => 'leads']) }}" class="btn secondary" style="display:inline-flex;align-items:center;gap:6px;">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    Clear
                </a>
            @endif
        </form>
    </div>

    <!-- Leads Table Card -->
    <div class="table-card">
        <div class="table-card-head">
            <div class="table-card-title">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#1677ff" stroke-width="2.5"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle></svg>
                Tenant Leads Directory
                <span style="font-size:12px;font-weight:700;color:var(--muted);margin-left:6px;">({{ $leads->total() }} records)</span>
            </div>
            <div style="font-size:12px;color:var(--muted);font-weight:600;">
                Showing page {{ $leads->currentPage() }} of {{ $leads->lastPage() }}
            </div>
        </div>

        @if($leads->count() > 0)
            <div class="table-wrap">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>Lead Name & Contact</th>
                            <th>Tenant Business</th>
                            <th>Pipeline Stage</th>
                            <th>AI Temperature</th>
                            <th>Priority</th>
                            <th>Status</th>
                            <th>Assigned Agent</th>
                            <th>Created</th>
                            <th style="text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($leads as $lead)
                            @php
                                $fullName = trim(($lead->first_name ?? '') . ' ' . ($lead->last_name ?? ''));
                                $leadName = $fullName !== '' ? $fullName : 'Lead #' . $lead->id;
                                $initial = strtoupper(substr($leadName, 0, 1));
                                $temp = strtoupper($lead->ai_temperature ?? 'COLD');
                                $prio = strtoupper($lead->priority ?? 'NORMAL');
                                $isConverted = !empty($lead->converted_at);
                                $isLost = !empty($lead->lost_at);
                            @endphp
                            <tr>
                                <!-- Lead Name & Contact -->
                                <td>
                                    <div class="lead-info-wrap">
                                        <div class="avatar-lead">{{ $initial }}</div>
                                        <div>
                                            <a href="{{ route('platform-admin.leads.show', $lead->public_id) }}" class="lead-name-link">
                                                {{ $leadName }}
                                            </a>
                                            <div class="lead-sub-meta">
                                                @if(!empty($lead->mobile))
                                                    <span>{{ $lead->mobile_country_code }}{{ $lead->mobile }}</span>
                                                @endif
                                                @if(!empty($lead->email))
                                                    <span>&bull; {{ $lead->email }}</span>
                                                @endif
                                            </div>
                                            <div style="font-size:10px;font-family:monospace;color:#94a3b8;margin-top:2px;">
                                                {{ $lead->public_id }}
                                            </div>
                                        </div>
                                    </div>
                                </td>

                                <!-- Tenant Business -->
                                <td>
                                    @if(!empty($lead->business_public_id))
                                        <a href="{{ route('platform-admin.businesses.show', $lead->business_public_id) }}" style="font-weight:700;color:var(--navy);">
                                            {{ $lead->business_name }}
                                        </a>
                                    @else
                                        <b>{{ $lead->business_name ?? '—' }}</b>
                                    @endif
                                    @if(!empty($lead->branch_name))
                                        <div style="font-size:11px;color:#64748b;margin-top:2px;">
                                            Branch: {{ $lead->branch_name }}
                                        </div>
                                    @endif
                                </td>

                                <!-- Pipeline Stage -->
                                <td>
                                    <span class="badge-stage">
                                        <span style="width:7px;height:7px;border-radius:50%;background:{{ $lead->stage_color ?: '#1677ff' }};display:inline-block;"></span>
                                        {{ $lead->stage_name ?? 'New' }}
                                    </span>
                                    <div style="font-size:10px;color:#94a3b8;margin-top:3px;">
                                        {{ $lead->pipeline_name ?? 'Default Pipeline' }}
                                    </div>
                                </td>

                                <!-- AI Temperature -->
                                <td>
                                    <span class="temp-badge {{ $temp === 'HOT' ? 'temp-hot' : ($temp === 'WARM' ? 'temp-warm' : 'temp-cold') }}">
                                        @if($temp === 'HOT') 🔥 @elseif($temp === 'WARM') ⚡ @else ❄️ @endif
                                        {{ $temp }}
                                    </span>
                                    @if($lead->ai_score)
                                        <span style="font-size:10px;font-weight:700;color:#64748b;margin-left:4px;">
                                            {{ number_format($lead->ai_score, 1) }}
                                        </span>
                                    @endif
                                </td>

                                <!-- Priority -->
                                <td>
                                    <span class="priority-pill priority-{{ $prio }}">
                                        {{ $prio }}
                                    </span>
                                </td>

                                <!-- Status -->
                                <td>
                                    @if($isConverted)
                                        <span class="status-pill converted">
                                            <span class="pulse-dot dot-green"></span>
                                            Won
                                        </span>
                                    @elseif($isLost)
                                        <span class="status-pill lost">
                                            <span class="pulse-dot dot-red"></span>
                                            Lost
                                        </span>
                                    @else
                                        <span class="status-pill active">
                                            <span class="pulse-dot dot-green"></span>
                                            Active
                                        </span>
                                    @endif
                                </td>

                                <!-- Assigned Agent -->
                                <td>
                                    @if(!empty($lead->assigned_user_name))
                                        <div style="font-weight:700;color:#0f172a;">{{ $lead->assigned_user_name }}</div>
                                        <div style="font-size:10px;color:#94a3b8;">{{ $lead->assigned_user_email }}</div>
                                    @else
                                        <span style="color:#94a3b8;font-size:12px;font-style:italic;">Unassigned</span>
                                    @endif
                                </td>

                                <!-- Created -->
                                <td>
                                    <div style="font-weight:600;color:#334155;white-space:nowrap;">
                                        {{ \Carbon\Carbon::parse($lead->created_at)->format('d M, Y') }}
                                    </div>
                                    <div style="font-size:11px;color:#94a3b8;margin-top:2px;">
                                        {{ \Carbon\Carbon::parse($lead->created_at)->diffForHumans() }}
                                    </div>
                                </td>

                                <!-- Actions -->
                                <td style="text-align:right;">
                                    <a href="{{ route('platform-admin.leads.show', $lead->public_id) }}" class="btn-action-view" title="View Lead Full Details">
                                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="padding:16px 20px;border-top:1px solid #edf1f7;">
                {{ $leads->links() }}
            </div>
        @else
            <div style="padding:60px 20px;text-align:center;color:#64748b;">
                No leads found matching your criteria.
            </div>
        @endif
    </div>

<!-- TAB 2: LEAD FOLLOW-UPS & SCHEDULES -->
@elseif($tab === 'followups')
    <!-- Search & Filters -->
    <div class="filter-card">
        <form method="GET" action="{{ route('platform-admin.leads.index') }}" class="filter-form">
            <input type="hidden" name="tab" value="followups">
            <div class="search-group">
                <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" name="q" value="{{ $q ?? '' }}" placeholder="Search lead name, phone, notes, or assigned agent..." class="search-input">
            </div>

            <select name="status" class="filter-select">
                <option value="">All Follow-up Statuses</option>
                <option value="pending" {{ ($status ?? '') === 'pending' ? 'selected' : '' }}>Pending Task</option>
                <option value="completed" {{ ($status ?? '') === 'completed' ? 'selected' : '' }}>Completed</option>
                <option value="cancelled" {{ ($status ?? '') === 'cancelled' ? 'selected' : '' }}>Cancelled</option>
            </select>

            <button type="submit" class="btn" style="display:inline-flex;align-items:center;gap:6px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                Filter
            </button>

            @if(!empty($q) || !empty($status))
                <a href="{{ route('platform-admin.leads.index', ['tab' => 'followups']) }}" class="btn secondary">Clear</a>
            @endif
        </form>
    </div>

    <!-- Followups Table Card -->
    <div class="table-card">
        <div class="table-card-head">
            <div class="table-card-title">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#d97706" stroke-width="2.5"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                Scheduled & Logged Follow-ups
                <span style="font-size:12px;font-weight:700;color:var(--muted);margin-left:6px;">({{ $followups->total() }} tasks)</span>
            </div>
            <div style="font-size:12px;color:var(--muted);font-weight:600;">
                Showing page {{ $followups->currentPage() }} of {{ $followups->lastPage() }}
            </div>
        </div>

        @if($followups->count() > 0)
            <div class="table-wrap">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>Scheduled Time</th>
                            <th>Lead Name</th>
                            <th>Tenant Business</th>
                            <th>Type</th>
                            <th>Assigned Agent</th>
                            <th>Status</th>
                            <th>Notes / Outcome</th>
                            <th>Auto-Reply</th>
                            <th style="text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($followups as $f)
                            @php
                                $sched = $f->scheduled_at ? \Carbon\Carbon::parse($f->scheduled_at) : null;
                                $type = strtolower($f->followup_type ?? 'call');
                                $fst = strtolower($f->status ?? 'pending');
                                $dotClass = $fst === 'completed' ? 'dot-green' : ($fst === 'pending' ? 'dot-amber' : 'dot-red');
                            @endphp
                            <tr>
                                <td>
                                    @if($sched)
                                        <div style="font-weight:750;color:#0f172a;white-space:nowrap;">{{ $sched->format('d M Y, H:i') }}</div>
                                        <div style="font-size:11px;color:#94a3b8;margin-top:2px;">{{ $sched->diffForHumans() }}</div>
                                    @else
                                        <span style="color:#94a3b8;">—</span>
                                    @endif
                                </td>

                                <td>
                                    @if(!empty($f->lead_public_id))
                                        <a href="{{ route('platform-admin.leads.show', $f->lead_public_id) }}" style="font-weight:750;color:var(--navy);">
                                            {{ trim(($f->lead_first_name ?? '') . ' ' . ($f->lead_last_name ?? '')) ?: 'Lead #' . $f->lead_id }}
                                        </a>
                                        @if(!empty($f->lead_mobile))
                                            <div style="font-size:11px;color:#64748b;">{{ $f->lead_mobile_code }}{{ $f->lead_mobile }}</div>
                                        @endif
                                    @else
                                        <b>Lead #{{ $f->lead_id }}</b>
                                    @endif
                                </td>

                                <td>
                                    <b>{{ $f->business_name ?? '—' }}</b>
                                    @if(!empty($f->branch_name))
                                        <div style="font-size:11px;color:#64748b;">{{ $f->branch_name }}</div>
                                    @endif
                                </td>

                                <td>
                                    <span class="pill-followup-type {{ $type }}">
                                        @if($type === 'call')
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
                                        @elseif($type === 'whatsapp')
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                                        @elseif($type === 'meeting')
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                                        @else
                                            <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path><polyline points="22,6 12,13 2,6"></polyline></svg>
                                        @endif
                                        {{ $type }}
                                    </span>
                                </td>

                                <td>
                                    @if(!empty($f->assigned_user_name))
                                        <div style="font-weight:700;color:#0f172a;">{{ $f->assigned_user_name }}</div>
                                        <div style="font-size:10px;color:#94a3b8;">{{ $f->assigned_user_email }}</div>
                                    @else
                                        <span style="color:#94a3b8;font-style:italic;">Unassigned</span>
                                    @endif
                                </td>

                                <td>
                                    <span class="status-pill {{ $fst }}">
                                        <span class="pulse-dot {{ $dotClass }}"></span>
                                        {{ $fst }}
                                    </span>
                                </td>

                                <td>
                                    <div style="max-width:240px;font-size:12px;color:#334155;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                                        {{ $f->notes ?: $f->outcome ?: 'No notes recorded' }}
                                    </div>
                                </td>

                                <td>
                                    @if($f->auto_reply_enabled)
                                        <span style="font-size:11px;font-weight:750;color:#059669;background:#ecfdf5;padding:2px 7px;border-radius:6px;">
                                            Auto-Reply ON
                                        </span>
                                    @else
                                        <span style="color:#94a3b8;font-size:11px;">Disabled</span>
                                    @endif
                                </td>

                                <td style="text-align:right;">
                                    @if(!empty($f->lead_public_id))
                                        <a href="{{ route('platform-admin.leads.show', $f->lead_public_id) }}" class="btn-action-view" title="View Lead Full Details">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="padding:16px 20px;border-top:1px solid #edf1f7;">
                {{ $followups->links() }}
            </div>
        @else
            <div style="padding:60px 20px;text-align:center;color:#64748b;">
                No scheduled follow-ups found.
            </div>
        @endif
    </div>

<!-- TAB 3: PIPELINES WITH STAGES -->
@elseif($tab === 'pipelines')
    <div style="margin-bottom:20px;">
        <h3 style="font-size:16px;font-weight:800;color:var(--navy);margin:0 0 6px 0;">Tenant CRM Pipelines & Multi-Stage Kanban Queues</h3>
        <div style="font-size:13px;color:#64748b;">Inspect active sales funnels, win probabilities, and lead distributions across all tenant stages.</div>
    </div>

    @forelse($pipelines as $pipe)
        <div class="pipeline-studio-card">
            <div class="pipeline-card-head">
                <div style="display:flex;align-items:center;gap:12px;">
                    <div style="width:36px;height:36px;border-radius:10px;background:#ecfdf5;color:#059669;display:inline-flex;align-items:center;justify-content:center;font-weight:800;">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="3" width="7" height="7"></rect><rect x="14" y="3" width="7" height="7"></rect><rect x="14" y="14" width="7" height="7"></rect><rect x="3" y="14" width="7" height="7"></rect></svg>
                    </div>
                    <div>
                        <div style="display:flex;align-items:center;gap:8px;">
                            <span style="font-size:15px;font-weight:800;color:var(--navy);">{{ $pipe->name }}</span>
                            @if($pipe->is_default)
                                <span style="font-size:10px;font-weight:800;background:#eff6ff;color:#1d4ed8;padding:2px 6px;border-radius:6px;">DEFAULT</span>
                            @endif
                            <span style="font-size:10px;font-family:monospace;background:#f1f5f9;color:#64748b;padding:2px 6px;border-radius:6px;">{{ $pipe->public_id }}</span>
                        </div>
                        <div style="font-size:12px;color:#64748b;margin-top:2px;">
                            Tenant: <b>{{ $pipe->business_name ?? 'Global Pipeline' }}</b>
                            @if(!empty($pipe->branch_name))
                                &bull; Branch: {{ $pipe->branch_name }}
                            @endif
                        </div>
                    </div>
                </div>

                <div>
                    <span style="font-size:13px;font-weight:800;color:#059669;background:#ecfdf5;padding:6px 12px;border-radius:12px;">
                        {{ $pipe->total_leads }} Leads Enrolled
                    </span>
                </div>
            </div>

            <!-- Stages Flow -->
            <div class="pipeline-stages-flow">
                @forelse($pipe->stages as $stage)
                    <div class="stage-flow-step">
                        <div>
                            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:6px;">
                                <span style="font-size:11px;font-weight:800;color:#64748b;">Step {{ $stage->sort_order }}</span>
                                <span style="width:10px;height:10px;border-radius:50%;background:{{ $stage->color ?: '#1677ff' }};display:inline-block;"></span>
                            </div>
                            <div style="font-size:14px;font-weight:800;color:var(--navy);margin-bottom:4px;">
                                {{ $stage->name }}
                            </div>
                            <div style="font-size:11px;color:#64748b;">
                                Win: {{ (int)$stage->win_probability }}%
                            </div>
                        </div>

                        <div style="margin-top:14px;display:flex;align-items:center;justify-content:space-between;border-top:1px solid #edf1f7;padding-top:8px;">
                            <span style="font-size:11px;font-weight:700;color:#64748b;">Active Leads:</span>
                            <span style="font-size:14px;font-weight:850;color:#1677ff;">{{ $stage->leads_count }}</span>
                        </div>
                    </div>
                @empty
                    <div style="color:#94a3b8;font-size:13px;padding:10px;">No stages configured in this pipeline.</div>
                @endforelse
            </div>
        </div>
    @empty
        <div style="padding:60px 20px;text-align:center;color:#64748b;background:#ffffff;border-radius:16px;">
            No CRM pipelines found.
        </div>
    @endforelse

<!-- TAB 4: LEAD ACTIVITIES AUDIT LOG -->
@elseif($tab === 'activities')
    <!-- Search & Filters -->
    <div class="filter-card">
        <form method="GET" action="{{ route('platform-admin.leads.index') }}" class="filter-form">
            <input type="hidden" name="tab" value="activities">
            <div class="search-group">
                <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" name="q" value="{{ $q ?? '' }}" placeholder="Search activity subject, actor, lead name, or description..." class="search-input">
            </div>

            <button type="submit" class="btn" style="display:inline-flex;align-items:center;gap:6px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                Filter
            </button>

            @if(!empty($q))
                <a href="{{ route('platform-admin.leads.index', ['tab' => 'activities']) }}" class="btn secondary">Clear</a>
            @endif
        </form>
    </div>

    <!-- Activities Table Card -->
    <div class="table-card">
        <div class="table-card-head">
            <div class="table-card-title">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#6366f1" stroke-width="2.5"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline></svg>
                Lead Events & Activities Stream
                <span style="font-size:12px;font-weight:700;color:var(--muted);margin-left:6px;">({{ $activities->total() }} events)</span>
            </div>
            <div style="font-size:12px;color:var(--muted);font-weight:600;">
                Showing page {{ $activities->currentPage() }} of {{ $activities->lastPage() }}
            </div>
        </div>

        @if($activities->count() > 0)
            <div class="table-wrap">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>Activity Timestamp</th>
                            <th>Lead Name</th>
                            <th>Tenant Business</th>
                            <th>Actor / User</th>
                            <th>Event Type</th>
                            <th>Subject & Description</th>
                            <th style="text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($activities as $act)
                            @php
                                $actTime = $act->activity_at ? \Carbon\Carbon::parse($act->activity_at) : ($act->created_at ? \Carbon\Carbon::parse($act->created_at) : null);
                            @endphp
                            <tr>
                                <td>
                                    @if($actTime)
                                        <div style="font-weight:750;color:#0f172a;white-space:nowrap;">{{ $actTime->format('d M Y, H:i:s') }}</div>
                                        <div style="font-size:11px;color:#94a3b8;margin-top:2px;">{{ $actTime->diffForHumans() }}</div>
                                    @else
                                        <span style="color:#94a3b8;">—</span>
                                    @endif
                                </td>

                                <td>
                                    @if(!empty($act->lead_public_id))
                                        <a href="{{ route('platform-admin.leads.show', $act->lead_public_id) }}" style="font-weight:750;color:var(--navy);">
                                            {{ trim(($act->lead_first_name ?? '') . ' ' . ($act->lead_last_name ?? '')) ?: 'Lead #' . $act->lead_id }}
                                        </a>
                                    @else
                                        <b>Lead #{{ $act->lead_id }}</b>
                                    @endif
                                </td>

                                <td>
                                    <b>{{ $act->business_name ?? '—' }}</b>
                                    @if(!empty($act->branch_name))
                                        <div style="font-size:11px;color:#64748b;">{{ $act->branch_name }}</div>
                                    @endif
                                </td>

                                <td>
                                    @if(!empty($act->actor_name))
                                        <div style="font-weight:700;color:#0f172a;">{{ $act->actor_name }}</div>
                                        <div style="font-size:10px;color:#94a3b8;">{{ $act->actor_email }}</div>
                                    @else
                                        <span style="color:#64748b;font-weight:600;">System Event</span>
                                    @endif
                                </td>

                                <td>
                                    <span style="display:inline-block;padding:3px 8px;border-radius:6px;font-size:11px;font-weight:800;font-family:monospace;background:#f3e8ff;color:#7e22ce;">
                                        {{ str_replace('_', ' ', $act->activity_type) }}
                                    </span>
                                </td>

                                <td>
                                    <div style="font-weight:700;color:#1e293b;">{{ $act->subject }}</div>
                                    @if(!empty($act->description))
                                        <div style="font-size:12px;color:#64748b;margin-top:2px;">{{ $act->description }}</div>
                                    @endif
                                </td>

                                <td style="text-align:right;">
                                    @if(!empty($act->lead_public_id))
                                        <a href="{{ route('platform-admin.leads.show', $act->lead_public_id) }}" class="btn-action-view" title="View Lead Details">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="padding:16px 20px;border-top:1px solid #edf1f7;">
                {{ $activities->links() }}
            </div>
        @else
            <div style="padding:60px 20px;text-align:center;color:#64748b;">
                No activity logs found.
            </div>
        @endif
    </div>

<!-- TAB 5: LEAD ASSIGNMENTS -->
@elseif($tab === 'assignments')
    <!-- Search & Filters -->
    <div class="filter-card">
        <form method="GET" action="{{ route('platform-admin.leads.index') }}" class="filter-form">
            <input type="hidden" name="tab" value="assignments">
            <div class="search-group">
                <svg class="search-icon" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                <input type="text" name="q" value="{{ $q ?? '' }}" placeholder="Search lead name, agent name, or tenant business..." class="search-input">
            </div>

            <button type="submit" class="btn" style="display:inline-flex;align-items:center;gap:6px;">
                <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                Filter
            </button>

            @if(!empty($q))
                <a href="{{ route('platform-admin.leads.index', ['tab' => 'assignments']) }}" class="btn secondary">Clear</a>
            @endif
        </form>
    </div>

    <!-- Assignments Table Card -->
    <div class="table-card">
        <div class="table-card-head">
            <div class="table-card-title">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="#7c3aed" stroke-width="2.5"><path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="8.5" cy="7" r="4"></circle><line x1="20" y1="8" x2="20" y2="14"></line><line x1="23" y1="11" x2="17" y2="11"></line></svg>
                Agent Assignments & Route Transfers
                <span style="font-size:12px;font-weight:700;color:var(--muted);margin-left:6px;">({{ $assignments->total() }} assignments)</span>
            </div>
            <div style="font-size:12px;color:var(--muted);font-weight:600;">
                Showing page {{ $assignments->currentPage() }} of {{ $assignments->lastPage() }}
            </div>
        </div>

        @if($assignments->count() > 0)
            <div class="table-wrap">
                <table class="table-modern">
                    <thead>
                        <tr>
                            <th>Assigned At</th>
                            <th>Lead Name</th>
                            <th>Tenant Business</th>
                            <th>Agent Route (From &rarr; To)</th>
                            <th>Assignment Mode</th>
                            <th>Assigned By</th>
                            <th style="text-align:right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($assignments as $asg)
                            @php
                                $asgTime = $asg->assigned_at ? \Carbon\Carbon::parse($asg->assigned_at) : ($asg->created_at ? \Carbon\Carbon::parse($asg->created_at) : null);
                            @endphp
                            <tr>
                                <td>
                                    @if($asgTime)
                                        <div style="font-weight:750;color:#0f172a;white-space:nowrap;">{{ $asgTime->format('d M Y, H:i') }}</div>
                                        <div style="font-size:11px;color:#94a3b8;margin-top:2px;">{{ $asgTime->diffForHumans() }}</div>
                                    @else
                                        <span style="color:#94a3b8;">—</span>
                                    @endif
                                </td>

                                <td>
                                    @if(!empty($asg->lead_public_id))
                                        <a href="{{ route('platform-admin.leads.show', $asg->lead_public_id) }}" style="font-weight:750;color:var(--navy);">
                                            {{ trim(($asg->lead_first_name ?? '') . ' ' . ($asg->lead_last_name ?? '')) ?: 'Lead #' . $asg->lead_id }}
                                        </a>
                                    @else
                                        <b>Lead #{{ $asg->lead_id }}</b>
                                    @endif
                                </td>

                                <td>
                                    <b>{{ $asg->business_name ?? '—' }}</b>
                                    @if(!empty($asg->branch_name))
                                        <div style="font-size:11px;color:#64748b;">{{ $asg->branch_name }}</div>
                                    @endif
                                </td>

                                <td>
                                    <div style="display:flex;align-items:center;gap:6px;">
                                        <span style="font-size:12px;color:#64748b;">
                                            {{ $asg->from_user_name ?: 'Unassigned' }}
                                        </span>
                                        <span style="color:#1677ff;font-weight:800;">&rarr;</span>
                                        <span style="font-size:13px;font-weight:800;color:#059669;background:#ecfdf5;padding:2px 8px;border-radius:6px;">
                                            {{ $asg->to_user_name ?: 'Unassigned' }}
                                        </span>
                                    </div>
                                </td>

                                <td>
                                    <span style="display:inline-block;padding:3px 8px;border-radius:6px;font-size:11px;font-weight:800;text-transform:uppercase;background:#eff6ff;color:#1d4ed8;">
                                        {{ $asg->assignment_type ?: 'manual' }}
                                    </span>
                                </td>

                                <td>
                                    <span style="font-size:12px;color:#334155;font-weight:600;">
                                        {{ $asg->assigner_name ?: 'System Routing' }}
                                    </span>
                                </td>

                                <td style="text-align:right;">
                                    @if(!empty($asg->lead_public_id))
                                        <a href="{{ route('platform-admin.leads.show', $asg->lead_public_id) }}" class="btn-action-view" title="View Lead Details">
                                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div style="padding:16px 20px;border-top:1px solid #edf1f7;">
                {{ $assignments->links() }}
            </div>
        @else
            <div style="padding:60px 20px;text-align:center;color:#64748b;">
                No assignment records found.
            </div>
        @endif
    </div>
@endif
@endsection