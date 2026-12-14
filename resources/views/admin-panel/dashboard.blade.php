@extends('admin-panel.layout') 
@section('title','Dashboard') 
@section('content')
<h1 class="title">Platform Dashboard</h1>
<div class="subtitle">Live multi-tenant performance, usage and system activity.</div>
@if(!empty($warnings))
<div class="error" style="margin-top:14px">
    <b>Some metrics are degraded</b>
    <ul>@foreach($warnings as $warning)<li>{{ $warning }}</li>@endforeach</ul>
</div>
@endif

<style>
/* ─── Global Card Hover Animations & Shadows ─── */
.kpi-action-card {
    position: relative;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    min-height: 122px;
    border-radius: 14px;
    padding: 16px 18px;
    cursor: pointer;
    text-decoration: none;
    transition: all 0.28s cubic-bezier(0.16, 1, 0.3, 1) !important;
}
.kpi-action-card:hover {
    transform: translateY(-4px);
}
.kpi-action-card .card-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.kpi-action-card .card-label {
    font-size: 13px;
    font-weight: 700;
    color: var(--navy);
    letter-spacing: 0.2px;
}
.kpi-action-card .icon-box {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
}
.kpi-action-card:hover .icon-box {
    transform: scale(1.08) rotate(-4deg);
}
.kpi-action-card .kpi-val {
    font-size: 27px;
    font-weight: 850;
    color: var(--navy);
    margin: 8px 0 6px;
    line-height: 1.1;
    transition: color 0.2s ease;
}
.kpi-action-card .kpi-sub {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 11px;
    font-weight: 600;
    padding: 3px 9px;
    border-radius: 12px;
    width: fit-content;
    transition: all 0.2s ease;
}
.kpi-action-card .pulse-indicator {
    width: 6px;
    height: 6px;
    border-radius: 50%;
}

/* ─── Blue Theme (Businesses) ─── */
.kpi-theme-blue {
    border: 1px solid #d4e5fb !important;
    border-left: 4px solid var(--blue) !important;
    background: linear-gradient(145deg, #ffffff 0%, #f4f8fe 100%) !important;
    box-shadow: 0 4px 14px rgba(22, 119, 255, 0.08), 0 1px 3px rgba(6, 26, 58, 0.04) !important;
}
.kpi-theme-blue:hover {
    box-shadow: 0 14px 28px rgba(22, 119, 255, 0.16), 0 4px 10px rgba(22, 119, 255, 0.08) !important;
    border-color: var(--blue) !important;
}
.kpi-theme-blue .icon-box { background: #e7f1ff; color: var(--blue); }
.kpi-theme-blue:hover .icon-box { background: var(--blue); color: #fff; box-shadow: 0 4px 12px rgba(22, 119, 255, 0.35); }
.kpi-theme-blue:hover .kpi-val { color: var(--blue); }
.kpi-theme-blue .kpi-sub { color: #07734d; background: #ecfdf5; border: 1px solid #bbf7d0; }
.kpi-theme-blue .pulse-indicator { background-color: #10b981; animation: pulse-blue 2s infinite; }

/* ─── Indigo Theme (Platform Users) ─── */
.kpi-theme-indigo {
    border: 1px solid #e0e7ff !important;
    border-left: 4px solid #4f46e5 !important;
    background: linear-gradient(145deg, #ffffff 0%, #f5f7ff 100%) !important;
    box-shadow: 0 4px 14px rgba(79, 70, 229, 0.08), 0 1px 3px rgba(15, 23, 42, 0.04) !important;
}
.kpi-theme-indigo:hover {
    box-shadow: 0 14px 28px rgba(79, 70, 229, 0.18), 0 4px 10px rgba(79, 70, 229, 0.08) !important;
    border-color: #4f46e5 !important;
}
.kpi-theme-indigo .icon-box { background: #eef2ff; color: #4f46e5; }
.kpi-theme-indigo:hover .icon-box { background: #4f46e5; color: #fff; box-shadow: 0 4px 12px rgba(79, 70, 229, 0.35); }
.kpi-theme-indigo:hover .kpi-val { color: #4f46e5; }
.kpi-theme-indigo .kpi-sub { color: #3730a3; background: #eef2ff; border: 1px solid #c7d2fe; }
.kpi-theme-indigo .pulse-indicator { background-color: #4f46e5; animation: pulse-indigo 2s infinite; }

/* ─── Cyan Theme (Total Leads) ─── */
.kpi-theme-cyan {
    border: 1px solid #cffafe !important;
    border-left: 4px solid #0284c7 !important;
    background: linear-gradient(145deg, #ffffff 0%, #f0fdfa 100%) !important;
    box-shadow: 0 4px 14px rgba(2, 132, 199, 0.08), 0 1px 3px rgba(15, 23, 42, 0.04) !important;
}
.kpi-theme-cyan:hover {
    box-shadow: 0 14px 28px rgba(2, 132, 199, 0.18), 0 4px 10px rgba(2, 132, 199, 0.08) !important;
    border-color: #0284c7 !important;
}
.kpi-theme-cyan .icon-box { background: #e0f2fe; color: #0284c7; }
.kpi-theme-cyan:hover .icon-box { background: #0284c7; color: #fff; box-shadow: 0 4px 12px rgba(2, 132, 199, 0.35); }
.kpi-theme-cyan:hover .kpi-val { color: #0284c7; }
.kpi-theme-cyan .kpi-sub { color: #0369a1; background: #e0f2fe; border: 1px solid #bae6fd; }
.kpi-theme-cyan .pulse-indicator { background-color: #0284c7; animation: pulse-cyan 2s infinite; }

/* ─── Green Theme (Connected WhatsApp) ─── */
.kpi-theme-green {
    border: 1px solid #d1fae5 !important;
    border-left: 4px solid #059669 !important;
    background: linear-gradient(145deg, #ffffff 0%, #f0fdf4 100%) !important;
    box-shadow: 0 4px 14px rgba(5, 150, 105, 0.08), 0 1px 3px rgba(15, 23, 42, 0.04) !important;
}
.kpi-theme-green:hover {
    box-shadow: 0 14px 28px rgba(5, 150, 105, 0.18), 0 4px 10px rgba(5, 150, 105, 0.08) !important;
    border-color: #059669 !important;
}
.kpi-theme-green .icon-box { background: #dcfce7; color: #059669; }
.kpi-theme-green:hover .icon-box { background: #059669; color: #fff; box-shadow: 0 4px 12px rgba(5, 150, 105, 0.35); }
.kpi-theme-green:hover .kpi-val { color: #059669; }
.kpi-theme-green .kpi-sub { color: #065f46; background: #dcfce7; border: 1px solid #a7f3d0; }
.kpi-theme-green .pulse-indicator { background-color: #10b981; animation: pulse-green 2s infinite; }

/* ─── Amber Theme (Credits Available) ─── */
.kpi-theme-amber {
    border: 1px solid #fef3c7 !important;
    border-left: 4px solid #d97706 !important;
    background: linear-gradient(145deg, #ffffff 0%, #fffbeb 100%) !important;
    box-shadow: 0 4px 14px rgba(217, 119, 6, 0.08), 0 1px 3px rgba(15, 23, 42, 0.04) !important;
}
.kpi-theme-amber:hover {
    box-shadow: 0 14px 28px rgba(217, 119, 6, 0.18), 0 4px 10px rgba(217, 119, 6, 0.08) !important;
    border-color: #d97706 !important;
}
.kpi-theme-amber .icon-box { background: #fef3c7; color: #d97706; }
.kpi-theme-amber:hover .icon-box { background: #d97706; color: #fff; box-shadow: 0 4px 12px rgba(217, 119, 6, 0.35); }
.kpi-theme-amber:hover .kpi-val { color: #d97706; }
.kpi-theme-amber .kpi-sub { color: #92400e; background: #fef3c7; border: 1px solid #fde68a; }
.kpi-theme-amber .pulse-indicator { background-color: #f59e0b; animation: pulse-amber 2s infinite; }

/* ─── Purple Theme (AI Requests) ─── */
.kpi-theme-purple {
    border: 1px solid #e9d5ff !important;
    border-left: 4px solid #8b5cf6 !important;
    background: linear-gradient(145deg, #ffffff 0%, #faf5ff 100%) !important;
    box-shadow: 0 4px 14px rgba(139, 92, 246, 0.08), 0 1px 3px rgba(30, 27, 75, 0.04) !important;
}
.kpi-theme-purple:hover {
    box-shadow: 0 14px 28px rgba(139, 92, 246, 0.18), 0 4px 10px rgba(139, 92, 246, 0.1) !important;
    border-color: #8b5cf6 !important;
}
.kpi-theme-purple .icon-box { background: #f3e8ff; color: #8b5cf6; }
.kpi-theme-purple:hover .icon-box { background: #8b5cf6; color: #fff; transform: scale(1.08) rotate(6deg); box-shadow: 0 4px 12px rgba(139, 92, 246, 0.35); }
.kpi-theme-purple:hover .kpi-val { color: #7c3aed; }
.kpi-theme-purple .kpi-sub { color: #6b21a8; background: #f5f3ff; border: 1px solid #ddd6fe; }
.kpi-theme-purple .pulse-indicator { background-color: #8b5cf6; animation: pulse-purple 2s infinite; }

/* ─── Rose Theme (AI Provider Cost) ─── */
.kpi-theme-rose {
    border: 1px solid #ffe4e6 !important;
    border-left: 4px solid #e11d48 !important;
    background: linear-gradient(145deg, #ffffff 0%, #fff1f2 100%) !important;
    box-shadow: 0 4px 14px rgba(225, 29, 72, 0.08), 0 1px 3px rgba(15, 23, 42, 0.04) !important;
}
.kpi-theme-rose:hover {
    box-shadow: 0 14px 28px rgba(225, 29, 72, 0.18), 0 4px 10px rgba(225, 29, 72, 0.08) !important;
    border-color: #e11d48 !important;
}
.kpi-theme-rose .icon-box { background: #ffe4e6; color: #e11d48; }
.kpi-theme-rose:hover .icon-box { background: #e11d48; color: #fff; box-shadow: 0 4px 12px rgba(225, 29, 72, 0.35); }
.kpi-theme-rose:hover .kpi-val { color: #e11d48; }
.kpi-theme-rose .kpi-sub { color: #9f1239; background: #ffe4e6; border: 1px solid #fecdd3; }
.kpi-theme-rose .pulse-indicator { background-color: #e11d48; animation: pulse-rose 2s infinite; }

/* ─── Teal Theme (Conversion Coverage) ─── */
.kpi-theme-teal {
    border: 1px solid #ccfbf1 !important;
    border-left: 4px solid #0d9488 !important;
    background: linear-gradient(145deg, #ffffff 0%, #f0fdfa 100%) !important;
    box-shadow: 0 4px 14px rgba(13, 148, 136, 0.08), 0 1px 3px rgba(15, 23, 42, 0.04) !important;
}
.kpi-theme-teal:hover {
    box-shadow: 0 14px 28px rgba(13, 148, 136, 0.18), 0 4px 10px rgba(13, 148, 136, 0.08) !important;
    border-color: #0d9488 !important;
}
.kpi-theme-teal .icon-box { background: #ccfbf1; color: #0d9488; }
.kpi-theme-teal:hover .icon-box { background: #0d9488; color: #fff; box-shadow: 0 4px 12px rgba(13, 148, 136, 0.35); }
.kpi-theme-teal:hover .kpi-val { color: #0d9488; }
.kpi-theme-teal .kpi-sub { color: #115e59; background: #ccfbf1; border: 1px solid #99f6e4; }
.kpi-theme-teal .pulse-indicator { background-color: #0d9488; animation: pulse-teal 2s infinite; }

/* ─── Keyframe Animations ─── */
@keyframes pulse-blue { 0%, 100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); } 50% { transform: scale(1.1); box-shadow: 0 0 0 5px rgba(16, 185, 129, 0); } }
@keyframes pulse-indigo { 0%, 100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(79, 70, 229, 0.7); } 50% { transform: scale(1.1); box-shadow: 0 0 0 5px rgba(79, 70, 229, 0); } }
@keyframes pulse-cyan { 0%, 100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(2, 132, 199, 0.7); } 50% { transform: scale(1.1); box-shadow: 0 0 0 5px rgba(2, 132, 199, 0); } }
@keyframes pulse-green { 0%, 100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); } 50% { transform: scale(1.1); box-shadow: 0 0 0 5px rgba(16, 185, 129, 0); } }
@keyframes pulse-amber { 0%, 100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(217, 119, 6, 0.7); } 50% { transform: scale(1.1); box-shadow: 0 0 0 5px rgba(217, 119, 6, 0); } }
@keyframes pulse-purple { 0%, 100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(139, 92, 246, 0.7); } 50% { transform: scale(1.1); box-shadow: 0 0 0 5px rgba(139, 92, 246, 0); } }
@keyframes pulse-rose { 0%, 100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(225, 29, 72, 0.7); } 50% { transform: scale(1.1); box-shadow: 0 0 0 5px rgba(225, 29, 72, 0); } }
@keyframes pulse-teal { 0%, 100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(13, 148, 136, 0.7); } 50% { transform: scale(1.1); box-shadow: 0 0 0 5px rgba(13, 148, 136, 0); } }

/* ─── Modern Interactive 7-Day Growth & Revenue Chart ─── */
.growth-chart-card {
    position: relative;
    background: #ffffff;
    border: 1px solid #e3eaf4 !important;
    border-radius: 16px !important;
    padding: 22px 22px 18px !important;
    box-shadow: 0 4px 20px rgba(6, 26, 58, 0.05) !important;
    overflow: visible !important;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    transition: box-shadow 0.3s cubic-bezier(0.16, 1, 0.3, 1), border-color 0.3s ease;
}
.growth-chart-card:hover {
    box-shadow: 0 12px 32px rgba(6, 26, 58, 0.08) !important;
    border-color: #cbd5e1 !important;
}

/* Mouse spotlight ambient overlay */
.growth-chart-card::before {
    content: '';
    position: absolute;
    inset: 0;
    border-radius: 16px;
    pointer-events: none;
    background: radial-gradient(
        500px circle at var(--mouse-x, 50%) var(--mouse-y, 50%),
        rgba(37, 99, 235, 0.08),
        rgba(139, 92, 246, 0.04) 40%,
        transparent 70%
    );
    opacity: 0;
    transition: opacity 0.35s ease;
    z-index: 1;
}
.growth-chart-card.has-pointer::before {
    opacity: 1;
}

/* Header Area */
.chart-header-wrap {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    margin-bottom: 22px;
    position: relative;
    z-index: 2;
}
.chart-title-group {
    display: flex;
    align-items: center;
    gap: 12px;
}
.chart-title-icon {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    background: linear-gradient(135deg, #e0f2fe 0%, #e0e7ff 100%);
    color: #2563eb;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 2px 8px rgba(37, 99, 235, 0.16);
    transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1);
}
.growth-chart-card:hover .chart-title-icon {
    transform: scale(1.08) rotate(3deg);
}
.chart-heading-text {
    font-size: 15px;
    font-weight: 800;
    color: var(--navy);
    line-height: 1.2;
    letter-spacing: -0.2px;
}
.chart-sub-text {
    font-size: 11px;
    color: var(--muted);
    font-weight: 500;
    margin-top: 3px;
}
.chart-actions-area {
    display: flex;
    align-items: center;
    gap: 12px;
    flex-wrap: wrap;
}
/* Segmented Analytics Switcher */
.chart-tab-switcher {
    display: inline-flex;
    align-items: center;
    background: #f1f5f9;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 3px;
    gap: 3px;
}
.chart-tab-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 11px;
    border-radius: 7px;
    font-size: 11px;
    font-weight: 700;
    color: #64748b;
    border: none;
    background: transparent;
    cursor: pointer;
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    white-space: nowrap;
}
.chart-tab-btn:hover {
    color: var(--navy);
}
.chart-tab-btn.active {
    background: #ffffff;
    box-shadow: 0 1px 4px rgba(6, 26, 58, 0.1);
}
.chart-tab-btn.active.tab-growth {
    color: #2563eb;
}
.chart-tab-btn.active.tab-revenue {
    color: #d97706;
}
.chart-tab-btn.active.tab-leads {
    color: #0891b2;
}
.chart-title-icon-revenue {
    background: linear-gradient(135deg, #fef3c7 0%, #fed7aa 100%) !important;
    color: #d97706 !important;
    box-shadow: 0 2px 8px rgba(217, 119, 6, 0.2) !important;
}
.chart-title-icon-leads {
    background: linear-gradient(135deg, #cffafe 0%, #a5f3fc 100%) !important;
    color: #0891b2 !important;
    box-shadow: 0 2px 8px rgba(8, 145, 178, 0.2) !important;
}
.chart-growth-badge {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 4px 10px;
    border-radius: 20px;
    background: #ecfdf5;
    border: 1px solid #a7f3d0;
    color: #047857;
    font-size: 11px;
    font-weight: 750;
    letter-spacing: 0.2px;
    box-shadow: 0 1px 3px rgba(16, 185, 129, 0.1);
}
.chart-growth-badge-amber {
    background: #fffbeb !important;
    border-color: #fde68a !important;
    color: #b45309 !important;
    box-shadow: 0 1px 3px rgba(217, 119, 6, 0.12) !important;
}
.chart-growth-badge-cyan {
    background: #ecfeff !important;
    border-color: #a5f3fc !important;
    color: #0e7490 !important;
    box-shadow: 0 1px 3px rgba(6, 182, 212, 0.12) !important;
}
.chart-legend {
    display: flex;
    align-items: center;
    gap: 10px;
}
.legend-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 11px;
    font-weight: 600;
    color: var(--muted);
    cursor: pointer;
    padding: 4px 9px;
    border-radius: 8px;
    border: 1px solid transparent;
    transition: all 0.2s ease;
    user-select: none;
}
.legend-pill:hover {
    background: #f1f5f9;
    border-color: #e2e8f0;
    color: var(--navy);
}
.legend-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    display: inline-block;
    transition: transform 0.2s ease;
}
.legend-pill:hover .legend-dot {
    transform: scale(1.3);
}
.legend-dot-users {
    background: linear-gradient(135deg, #38bdf8, #1677ff);
    box-shadow: 0 0 8px rgba(22, 119, 255, 0.5);
}
.legend-dot-biz {
    background: linear-gradient(135deg, #c084fc, #8b5cf6);
    box-shadow: 0 0 8px rgba(139, 92, 246, 0.5);
}
.legend-dot-revenue {
    background: linear-gradient(135deg, #fbbf24, #d97706);
    box-shadow: 0 0 8px rgba(217, 119, 6, 0.5);
}
.legend-dot-orders {
    background: linear-gradient(135deg, #34d399, #059669);
    box-shadow: 0 0 8px rgba(16, 185, 129, 0.5);
}

/* Chart Canvas & Stage */
.chart-stage-container {
    position: relative;
    padding-left: 28px;
    padding-top: 15px;
    z-index: 2;
}

/* Y-Axis Grid Lines & Labels */
.chart-gridlines {
    position: absolute;
    left: 28px;
    right: 0;
    top: 15px;
    bottom: 46px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    pointer-events: none;
}
.grid-row {
    position: relative;
    width: 100%;
    border-bottom: 1px dashed #e8edf6;
}
.grid-label {
    position: absolute;
    right: 100%;
    margin-right: 10px;
    top: 50%;
    transform: translateY(-50%);
    font-size: 10px;
    font-weight: 700;
    color: #94a3b8;
    user-select: none;
}

/* Main Columns Track */
.chart-columns {
    position: relative;
    height: 250px;
    display: flex;
    align-items: flex-end;
    gap: 12px;
    z-index: 3;
}
.chart-column {
    flex: 1;
    height: 100%;
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    align-items: center;
    position: relative;
    cursor: pointer;
    border-radius: 12px 12px 6px 6px;
    transition: background 0.25s ease;
    padding: 0 4px;
}
.chart-column:hover {
    background: linear-gradient(180deg, rgba(22, 119, 255, 0.05) 0%, rgba(22, 119, 255, 0.01) 100%);
}
.chart-column.is-today-col {
    background: linear-gradient(180deg, rgba(56, 189, 248, 0.04) 0%, transparent 100%);
}

/* Vertical Bar Pillar */
.bar-pillar-wrap {
    width: 100%;
    max-width: 34px;
    height: calc(100% - 38px);
    display: flex;
    align-items: flex-end;
    justify-content: center;
    position: relative;
}
.bar-pillar {
    width: 100%;
    position: relative;
    border-radius: 8px 8px 3px 3px;
    overflow: hidden;
    transform-origin: bottom center;
    animation: barRiseUp 0.75s cubic-bezier(0.34, 1.3, 0.64, 1) both;
    transition: transform 0.25s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.25s ease, filter 0.25s ease;
    display: flex;
    flex-direction: column-reverse; /* Users bottom, businesses top */
}
.bar-pillar::after {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(90deg, rgba(255,255,255,0) 0%, rgba(255,255,255,0.25) 50%, rgba(255,255,255,0) 100%);
    opacity: 0;
    transition: opacity 0.25s ease;
    pointer-events: none;
}
.chart-column:hover .bar-pillar {
    transform: translateY(-6px) scaleX(1.06);
    filter: drop-shadow(0 8px 18px rgba(37, 99, 235, 0.38));
}
.chart-column:hover .bar-pillar::after {
    opacity: 1;
}

/* User & Business Segments */
.bar-seg {
    width: 100%;
    transition: opacity 0.25s ease, filter 0.25s ease;
    position: relative;
}
.bar-seg-users {
    background: linear-gradient(180deg, #38bdf8 0%, #1677ff 100%);
}
.bar-seg-biz {
    background: linear-gradient(180deg, #d8b4fe 0%, #8b5cf6 100%);
    border-bottom: 1px solid rgba(255, 255, 255, 0.3);
}
.bar-seg-revenue {
    background: linear-gradient(180deg, #fbbf24 0%, #d97706 100%);
    border-radius: 8px 8px 3px 3px;
    position: relative;
    width: 100%;
}
.bar-pillar-revenue {
    box-shadow: 0 2px 8px rgba(217, 119, 6, 0.18);
}
.chart-column:hover .bar-pillar-revenue {
    transform: translateY(-6px) scaleX(1.06);
    filter: drop-shadow(0 8px 18px rgba(217, 119, 6, 0.45));
}
.chart-column:hover .bar-seg-revenue {
    background: linear-gradient(180deg, #fcd34d 0%, #b45309 100%);
}

/* Lead Source Bar Segments & Pillars */
.bar-pillar-lead {
    box-shadow: 0 2px 8px rgba(8, 145, 178, 0.18);
}
.chart-column:hover .bar-pillar-lead {
    transform: translateY(-6px) scaleX(1.06);
    filter: drop-shadow(0 8px 18px rgba(8, 145, 178, 0.4));
}
.bar-seg-lead-converted {
    background: linear-gradient(180deg, #34d399 0%, #10b981 100%);
    border-bottom: 1px solid rgba(255, 255, 255, 0.3);
}
.bar-seg-lead-active {
    background: var(--source-gradient, linear-gradient(180deg, #38bdf8 0%, #0284c7 100%));
}
.bar-seg-lead-lost {
    background: linear-gradient(180deg, #cbd5e1 0%, #94a3b8 100%);
    border-top: 1px solid rgba(255, 255, 255, 0.3);
}

/* Dedicated Lead Sources Card */
.lead-sources-card {
    position: relative;
    background: #ffffff;
    border: 1px solid #e3eaf4 !important;
    border-radius: 16px !important;
    padding: 22px 22px 20px !important;
    box-shadow: 0 4px 20px rgba(6, 26, 58, 0.05) !important;
    overflow: hidden;
    transition: box-shadow 0.3s cubic-bezier(0.16, 1, 0.3, 1), border-color 0.3s ease;
}
.lead-sources-card:hover {
    box-shadow: 0 12px 32px rgba(8, 145, 178, 0.08) !important;
    border-color: #cbd5e1 !important;
}
.lead-sources-grid {
    display: grid;
    grid-template-columns: 1.4fr 1fr;
    gap: 24px;
    align-items: center;
    margin-top: 16px;
}
@media (max-width: 900px) {
    .lead-sources-grid {
        grid-template-columns: 1fr;
    }
}
.source-bar-row {
    margin-bottom: 16px;
}
.source-bar-row:last-child {
    margin-bottom: 0;
}
.source-bar-meta {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 6px;
    font-size: 13px;
    font-weight: 700;
}
.source-bar-name {
    display: flex;
    align-items: center;
    gap: 8px;
    color: var(--navy);
}
.source-icon-badge {
    width: 24px;
    height: 24px;
    border-radius: 6px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 11px;
}
.source-bar-stat {
    display: flex;
    align-items: center;
    gap: 8px;
}
.source-track {
    width: 100%;
    height: 14px;
    background: #f1f5f9;
    border-radius: 8px;
    overflow: hidden;
    position: relative;
    box-shadow: inset 0 1px 2px rgba(0, 0, 0, 0.06);
    display: flex;
}
.source-fill {
    height: 100%;
    border-radius: 8px;
    transition: width 0.8s cubic-bezier(0.16, 1, 0.3, 1);
    position: relative;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.12);
}
.source-kpi-box {
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 12px;
    padding: 16px;
    display: flex;
    flex-direction: column;
    gap: 12px;
}

/* Top / bottom segment corners */
.bar-pillar > .bar-seg:last-child {
    border-top-left-radius: 8px;
    border-top-right-radius: 8px;
}
.bar-pillar > .bar-seg:first-child {
    border-bottom-left-radius: 3px;
    border-bottom-right-radius: 3px;
}

/* Legend Highlight Interactivity */
.growth-chart-card.highlight-users .bar-seg-biz {
    opacity: 0.25;
    filter: grayscale(0.7);
}
.growth-chart-card.highlight-users .bar-seg-users {
    box-shadow: 0 0 14px rgba(22, 119, 255, 0.8);
}
.growth-chart-card.highlight-biz .bar-seg-users {
    opacity: 0.25;
    filter: grayscale(0.7);
}
.growth-chart-card.highlight-biz .bar-seg-biz {
    box-shadow: 0 0 14px rgba(139, 92, 246, 0.8);
}

/* Zero State Pill */
.bar-pillar-empty {
    width: 100%;
    height: 4px;
    background: #e2e8f0;
    border-radius: 4px;
    transition: background 0.2s ease, transform 0.2s ease;
}
.chart-column:hover .bar-pillar-empty {
    background: #94a3b8;
    transform: scaleX(1.1);
}

/* Floating Top Count Pill */
.pillar-top-val {
    position: absolute;
    bottom: 100%;
    left: 50%;
    transform: translateX(-50%) translateY(-6px);
    font-size: 10px;
    font-weight: 800;
    color: var(--muted);
    background: #f1f5f9;
    padding: 1px 6px;
    border-radius: 10px;
    white-space: nowrap;
    opacity: 0.9;
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    box-shadow: 0 1px 3px rgba(0,0,0,0.06);
    pointer-events: none;
}
.chart-column:hover .pillar-top-val {
    opacity: 1;
    color: #ffffff;
    background: var(--navy);
    transform: translateX(-50%) translateY(-9px) scale(1.1);
    box-shadow: 0 4px 12px rgba(6, 26, 58, 0.25);
}

/* Column Footer (Label + Active Indicator) */
.column-footer {
    height: 40px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    margin-top: 4px;
    gap: 3px;
}
.column-day-label {
    font-size: 11px;
    font-weight: 600;
    color: var(--muted);
    transition: color 0.2s ease, transform 0.2s ease;
    white-space: nowrap;
}
.chart-column:hover .column-day-label {
    color: var(--blue);
    font-weight: 800;
    transform: translateY(-1px);
}
.column-today-dot {
    width: 5px;
    height: 5px;
    border-radius: 50%;
    background: var(--blue);
    box-shadow: 0 0 6px rgba(22, 119, 255, 0.6);
}

/* Floating Tooltip */
.chart-tooltip {
    position: absolute;
    bottom: calc(100% + 14px);
    left: 50%;
    transform: translateX(-50%) translateY(8px);
    background: rgba(6, 26, 58, 0.95);
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
    border: 1px solid rgba(255, 255, 255, 0.16);
    border-radius: 11px;
    padding: 9px 13px;
    color: #ffffff;
    font-size: 11px;
    box-shadow: 0 14px 30px rgba(6, 26, 58, 0.38), 0 2px 6px rgba(0,0,0,0.15);
    pointer-events: none;
    opacity: 0;
    visibility: hidden;
    transition: opacity 0.2s cubic-bezier(0.16, 1, 0.3, 1), transform 0.2s cubic-bezier(0.16, 1, 0.3, 1), visibility 0.2s;
    z-index: 50;
    min-width: 136px;
}
.chart-tooltip::after {
    content: '';
    position: absolute;
    top: 100%;
    left: 50%;
    transform: translateX(-50%);
    border-width: 6px;
    border-style: solid;
    border-color: rgba(6, 26, 58, 0.95) transparent transparent transparent;
}
.chart-column:hover .chart-tooltip {
    opacity: 1;
    visibility: visible;
    transform: translateX(-50%) translateY(0);
}
.tooltip-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    border-bottom: 1px solid rgba(255, 255, 255, 0.14);
    padding-bottom: 5px;
    margin-bottom: 6px;
    font-weight: 700;
    color: #f1f5f9;
}
.tooltip-today-badge {
    background: rgba(56, 189, 248, 0.28);
    color: #38bdf8;
    padding: 1px 6px;
    border-radius: 4px;
    font-size: 9px;
    font-weight: 800;
    letter-spacing: 0.3px;
}
.tooltip-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin: 3px 0;
    font-size: 11px;
}
.tooltip-metric {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    color: #cbd5e1;
}
.tooltip-metric-val {
    font-weight: 800;
    color: #ffffff;
}

@keyframes barRiseUp {
    0% {
        transform: scaleY(0);
        opacity: 0;
    }
    100% {
        transform: scaleY(1);
        opacity: 1;
    }
}

/* Summary Strip at bottom of chart card */
.chart-summary-strip {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 10px;
    padding-top: 14px;
    margin-top: 14px;
    border-top: 1px solid #eef2f8;
    position: relative;
    z-index: 2;
}
.summary-stat-cell {
    background: #f8fafc;
    border: 1px solid #f1f5f9;
    border-radius: 10px;
    padding: 8px 10px;
    display: flex;
    flex-direction: column;
    gap: 2px;
    transition: all 0.2s ease;
}
.summary-stat-cell:hover {
    background: #ffffff;
    border-color: #cbd5e1;
    box-shadow: 0 2px 8px rgba(6, 26, 58, 0.06);
    transform: translateY(-2px);
}
.summary-stat-label {
    font-size: 10px;
    font-weight: 700;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: 0.3px;
}
.summary-stat-val {
    font-size: 14px;
    font-weight: 850;
    color: var(--navy);
    line-height: 1.2;
}
.summary-stat-sub {
    font-size: 10px;
    color: #64748b;
    font-weight: 500;
}

@media (max-width: 768px) {
    .chart-columns { gap: 6px; height: 210px; }
    .bar-pillar-wrap { max-width: 24px; }
    .column-day-label { font-size: 9px; }
    .chart-stage-container { padding-left: 22px; }
    .chart-header-wrap { flex-direction: column; align-items: flex-start; gap: 10px; }
    .chart-summary-strip { grid-template-columns: repeat(2, 1fr); }
}

/* ─── Interactive Recent AI Operations Card ─── */
.recent-ai-card {
    position: relative;
    background: #ffffff;
    border: 1px solid #e3eaf4 !important;
    border-radius: 16px !important;
    padding: 22px 20px 18px !important;
    box-shadow: 0 4px 20px rgba(6, 26, 58, 0.05) !important;
    overflow: hidden;
    transition: box-shadow 0.3s cubic-bezier(0.16, 1, 0.3, 1), border-color 0.3s ease;
}
.recent-ai-card:hover {
    box-shadow: 0 12px 32px rgba(139, 92, 246, 0.08) !important;
    border-color: #cbd5e1 !important;
}
.recent-ai-card::before {
    content: '';
    position: absolute;
    inset: 0;
    border-radius: 16px;
    pointer-events: none;
    background: radial-gradient(
        420px circle at var(--mouse-x, 50%) var(--mouse-y, 50%),
        rgba(139, 92, 246, 0.08),
        rgba(56, 189, 248, 0.03) 45%,
        transparent 70%
    );
    opacity: 0;
    transition: opacity 0.35s ease;
    z-index: 1;
}
.recent-ai-card.has-pointer::before {
    opacity: 1;
}

/* ─── Interactive Recently Registered Businesses Card ─── */
.recent-biz-card {
    position: relative;
    background: #ffffff;
    border: 1px solid #e3eaf4 !important;
    border-radius: 16px !important;
    padding: 22px 22px 18px !important;
    box-shadow: 0 4px 20px rgba(6, 26, 58, 0.05) !important;
    overflow: hidden;
    transition: box-shadow 0.3s cubic-bezier(0.16, 1, 0.3, 1), border-color 0.3s ease;
}
.recent-biz-card:hover {
    box-shadow: 0 12px 32px rgba(22, 119, 255, 0.08) !important;
    border-color: #cbd5e1 !important;
}
.recent-biz-card::before {
    content: '';
    position: absolute;
    inset: 0;
    border-radius: 16px;
    pointer-events: none;
    background: radial-gradient(
        520px circle at var(--mouse-x, 50%) var(--mouse-y, 50%),
        rgba(22, 119, 255, 0.07),
        rgba(14, 165, 233, 0.03) 45%,
        transparent 70%
    );
    opacity: 0;
    transition: opacity 0.35s ease;
    z-index: 1;
}
.recent-biz-card.has-pointer::before {
    opacity: 1;
}

/* Common Section Header Elements */
.section-header-wrap {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 16px;
    position: relative;
    z-index: 2;
    flex-wrap: wrap;
    gap: 10px;
}
.section-title-group {
    display: flex;
    align-items: center;
    gap: 12px;
}
.section-icon-box {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: transform 0.3s cubic-bezier(0.16, 1, 0.3, 1);
    flex-shrink: 0;
}
.recent-ai-card:hover .section-icon-box {
    transform: scale(1.08) rotate(4deg);
}
.recent-biz-card:hover .section-icon-box {
    transform: scale(1.08) rotate(-3deg);
}
.section-icon-purple {
    background: linear-gradient(135deg, #f3e8ff 0%, #e9d5ff 100%);
    color: #8b5cf6;
    box-shadow: 0 2px 8px rgba(139, 92, 246, 0.18);
}
.section-icon-blue {
    background: linear-gradient(135deg, #e0f2fe 0%, #dbeafe 100%);
    color: #1677ff;
    box-shadow: 0 2px 8px rgba(22, 119, 255, 0.18);
}
.section-main-title {
    font-size: 15px;
    font-weight: 800;
    color: var(--navy);
    line-height: 1.2;
    letter-spacing: -0.2px;
}
.section-sub-title {
    font-size: 11px;
    color: var(--muted);
    font-weight: 500;
    margin-top: 2px;
}
.section-header-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 12px;
    font-weight: 700;
    color: var(--blue);
    background: #f0f7ff;
    padding: 6px 13px;
    border-radius: 20px;
    border: 1px solid #d4e5fb;
    text-decoration: none;
    transition: all 0.22s ease;
}
.section-header-btn:hover {
    background: var(--blue);
    color: #ffffff;
    border-color: var(--blue);
    box-shadow: 0 4px 12px rgba(22, 119, 255, 0.28);
    transform: translateX(2px);
}
.section-header-btn .btn-arrow {
    transition: transform 0.2s ease;
    display: inline-block;
}
.section-header-btn:hover .btn-arrow {
    transform: translateX(3px);
}

/* Modern Dashboard Tables */
.modern-dash-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    position: relative;
    z-index: 2;
}
.modern-dash-table th {
    font-size: 10px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.8px;
    color: #64748b;
    padding: 10px 12px;
    border-bottom: 1px solid #e8edf5;
    background: #f8fafc;
}
.modern-dash-table th:first-child {
    border-top-left-radius: 8px;
    border-bottom-left-radius: 8px;
}
.modern-dash-table th:last-child {
    border-top-right-radius: 8px;
    border-bottom-right-radius: 8px;
}
.modern-dash-table td {
    padding: 11px 12px;
    border-bottom: 1px solid #f1f5f9;
    vertical-align: middle;
    transition: background 0.2s ease;
}
.modern-dash-table tbody tr {
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
}
.recent-biz-card .modern-dash-table tbody tr:hover td {
    background: #f6f9fe;
}
.recent-ai-card .modern-dash-table tbody tr:hover td {
    background: #faf7ff;
}

/* Monogram Avatar */
.biz-avatar {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    background: linear-gradient(135deg, #1677ff 0%, #38bdf8 100%);
    color: #fff;
    font-weight: 850;
    font-size: 14px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 2px 6px rgba(22, 119, 255, 0.22);
    flex-shrink: 0;
    transition: transform 0.2s ease;
}
.modern-dash-table tbody tr:hover .biz-avatar {
    transform: scale(1.08) rotate(3deg);
}

.biz-name-link {
    text-decoration: none;
    transition: color 0.2s ease;
}
.biz-name-link:hover {
    color: var(--blue) !important;
    text-decoration: underline;
}

/* Operation Media Badge */
.media-kind-badge {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 2px 7px;
    border-radius: 6px;
    font-size: 10px;
    font-weight: 750;
}
.media-kind-badge.is-image {
    background: #e0f2fe;
    color: #0284c7;
    border: 1px solid #bae6fd;
}
.media-kind-badge.is-video {
    background: #f3e8ff;
    color: #7c3aed;
    border: 1px solid #ddd6fe;
}
.media-kind-badge.is-other {
    background: #f1f5f9;
    color: #475569;
    border: 1px solid #e2e8f0;
}

/* Status Pill with Pulsing Dot */
.dash-status-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 3px 9px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
    text-transform: capitalize;
    white-space: nowrap;
}
.dash-status-pill.status-active,
.dash-status-pill.status-completed {
    background: #ecfdf5;
    color: #047857;
    border: 1px solid #a7f3d0;
}
.dash-status-pill.status-processing,
.dash-status-pill.status-pending,
.dash-status-pill.status-queued {
    background: #fffbeb;
    color: #b45309;
    border: 1px solid #fde68a;
}
.dash-status-pill.status-failed,
.dash-status-pill.status-suspended {
    background: #fef2f2;
    color: #b91c1c;
    border: 1px solid #fecaca;
}
.dash-status-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    display: inline-block;
}
.status-active .dash-status-dot,
.status-completed .dash-status-dot {
    background-color: #10b981;
    box-shadow: 0 0 6px rgba(16, 185, 129, 0.6);
    animation: statusPulseGreen 2s infinite;
}
.status-processing .dash-status-dot,
.status-pending .dash-status-dot,
.status-queued .dash-status-dot {
    background-color: #f59e0b;
    box-shadow: 0 0 6px rgba(245, 158, 11, 0.6);
    animation: statusPulseAmber 2s infinite;
}
.status-failed .dash-status-dot,
.status-suspended .dash-status-dot {
    background-color: #ef4444;
}

@keyframes statusPulseGreen {
    0%, 100% { transform: scale(0.95); opacity: 0.8; }
    50% { transform: scale(1.2); opacity: 1; }
}
@keyframes statusPulseAmber {
    0%, 100% { transform: scale(0.95); opacity: 0.8; }
    50% { transform: scale(1.2); opacity: 1; }
}

/* Action Icon Buttons */
.dash-action-btn {
    width: 30px;
    height: 30px;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: #f1f5f9;
    color: #475569;
    border: 1px solid #e2e8f0;
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    text-decoration: none;
    flex-shrink: 0;
}
.dash-action-btn:hover {
    background: var(--blue);
    color: #ffffff;
    border-color: var(--blue);
    transform: translateY(-2px);
    box-shadow: 0 4px 10px rgba(22, 119, 255, 0.28);
}
</style>

@php
$cards = [
    [
        'id' => 'businesses',
        'title' => 'Businesses',
        'count' => number_format($metrics['businesses']),
        'sub' => 'active: ' . number_format($metrics['active_businesses']),
        'route' => route('platform-admin.businesses.index'),
        'class' => 'kpi-theme-blue',
        'tooltip' => 'View all businesses and branches in table view',
        'icon' => '<rect x="4" y="2" width="16" height="20" rx="2" ry="2"></rect><path d="M9 22v-4h6v4"></path><path d="M8 6h.01"></path><path d="M16 6h.01"></path><path d="M12 6h.01"></path><path d="M12 10h.01"></path><path d="M12 14h.01"></path><path d="M16 10h.01"></path><path d="M16 14h.01"></path><path d="M8 10h.01"></path><path d="M8 14h.01"></path>',
    ],
    [
        'id' => 'users',
        'title' => 'Platform users',
        'count' => number_format($metrics['users']),
        'sub' => 'active: ' . number_format($metrics['active_users']),
        'route' => route('platform-admin.users.index'),
        'class' => 'kpi-theme-indigo',
        'tooltip' => 'View all platform user accounts in table view',
        'icon' => '<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path>',
    ],
    [
        'id' => 'leads',
        'title' => 'Total leads',
        'count' => number_format($metrics['leads']),
        'sub' => 'converted: ' . number_format($metrics['converted_leads']),
        'route' => route('platform-admin.leads.index'),
        'class' => 'kpi-theme-cyan',
        'tooltip' => 'View all leads across tenants in table view',
        'icon' => '<circle cx="12" cy="12" r="10"></circle><circle cx="12" cy="12" r="6"></circle><circle cx="12" cy="12" r="2"></circle>',
    ],
    [
        'id' => 'whatsapp',
        'title' => 'Connected WhatsApp',
        'count' => number_format($metrics['whatsapp']),
        'sub' => 'live of ' . number_format($metrics['total_whatsapp']) . ' accounts',
        'route' => route('platform-admin.whatsapp.index'),
        'class' => 'kpi-theme-green',
        'tooltip' => 'View all WhatsApp accounts in table view',
        'icon' => '<path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path>',
    ],
    [
        'id' => 'credits',
        'title' => 'Credits available',
        'count' => number_format($metrics['credits']),
        'sub' => 'wallets: ' . number_format($metrics['credits_wallets']),
        'route' => route('platform-admin.credits'),
        'class' => 'kpi-theme-amber',
        'tooltip' => 'View credit wallets and balances in table view',
        'icon' => '<rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line>',
    ],
    [
        'id' => 'ai_requests',
        'title' => 'AI requests',
        'count' => number_format($metrics['ai_requests']),
        'sub' => 'completed: ' . number_format($metrics['ai_completed']),
        'route' => route('platform-admin.ai-requests.index'),
        'class' => 'kpi-theme-purple',
        'tooltip' => 'View all AI image and video requests in table view',
        'icon' => '<path d="M9.937 15.5A2 2 0 0 0 8.5 14.063l-6.135-1.582a.5.5 0 0 1 0-.962L8.5 9.936A2 2 0 0 0 9.937 8.5l1.582-6.135a.5.5 0 0 1 .963 0L14.063 8.5A2 2 0 0 0 15.5 9.937l6.135 1.581a.5.5 0 0 1 0 .964L15.5 14.063a2 2 0 0 0-1.437 1.437l-1.582 6.135a.5.5 0 0 1-.963 0z"></path><path d="M20 3v4"></path><path d="M22 5h-4"></path>',
    ],
    [
        'id' => 'ai_cost',
        'title' => 'AI provider cost',
        'count' => '₹' . number_format($metrics['ai_cost_minor'] / 100, 2),
        'sub' => 'tokens: ' . number_format($metrics['ai_tokens']),
        'route' => route('platform-admin.ai'),
        'class' => 'kpi-theme-rose',
        'tooltip' => 'View AI operations and cost audit in table view',
        'icon' => '<line x1="12" y1="1" x2="12" y2="23"></line><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>',
    ],
    [
        'id' => 'conversion',
        'title' => 'Conversion coverage',
        'count' => $metrics['conversion_coverage'],
        'sub' => 'leads per business',
        'route' => route('platform-admin.leads.index'),
        'class' => 'kpi-theme-teal',
        'tooltip' => 'Explore leads conversion in table view',
        'icon' => '<polyline points="23 6 13.5 15.5 8.5 10.5 1 18"></polyline><polyline points="17 6 23 6 23 12"></polyline>',
    ],
    [
        'id' => 'support',
        'title' => 'Support Tickets',
        'count' => number_format($metrics['support']['open'] ?? 0),
        'sub' => 'need an answer • ' . number_format($metrics['support']['waiting'] ?? 0) . ' waiting for customer',
        'route' => route('super-admin.operations-support.support-ticket-queue'),
        'class' => 'kpi-theme-rose',
        'tooltip' => 'Read and answer support tickets',
        'icon' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>',
    ],
    [
        'id' => 'orders',
        'title' => 'Orders & Revenue',
        'count' => number_format($metrics['orders'] ?? 0),
        'sub' => number_format($metrics['paid_orders'] ?? 0) . ' paid • ' . '₹' . number_format(($metrics['orders_revenue_minor'] ?? 0) / 100),
        'route' => route('platform-admin.orders.index'),
        'class' => 'kpi-theme-amber',
        'tooltip' => 'View all platform orders and payments in table view',
        'icon' => '<circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>',
    ],
    [
        'id' => 'plans',
        'title' => 'Plans & Features',
        'count' => number_format($metrics['plans'] ?? 0),
        'sub' => number_format($metrics['active_plans'] ?? 0) . ' active tiers',
        'route' => route('platform-admin.plans.index'),
        'class' => 'kpi-theme-indigo',
        'tooltip' => 'View all subscription plans and feature limits in table view',
        'icon' => '<path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"></path>',
    ],
];
@endphp

<!-- Dynamic Clickable KPI Cards Grid -->
<div class="grid kpis">
    @foreach($cards as $c)
    <a href="{{ $c['route'] }}" class="card kpi kpi-action-card {{ $c['class'] }}" title="{{ $c['tooltip'] }}">
        <div class="card-head">
            <span class="card-label">{{ $c['title'] }}</span>
            <div class="icon-box">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    {!! $c['icon'] !!}
                </svg>
            </div>
        </div>
        <div class="kpi-val">{{ $c['count'] }}</div>
        <div class="kpi-sub">
            <span class="pulse-indicator"></span>
            <span>{{ $c['sub'] }}</span>
        </div>
    </a>
    @endforeach
</div>

<!-- Growth & AI Operations Tables -->
<div class="grid row2">
    <div class="card growth-chart-card">
        @php
            if (!function_exists('formatIndianCompact')) {
                function formatIndianCompact($amount) {
                    $amount = (float) $amount;
                    if ($amount <= 0) {
                        return '0';
                    }
                    if ($amount >= 10000000) {
                        $val = round($amount / 10000000, 2);
                        return (floor($val) == $val ? (int)$val : $val) . 'C';
                    }
                    if ($amount >= 100000) {
                        $val = round($amount / 100000, 2);
                        return (floor($val) == $val ? (int)$val : $val) . 'L';
                    }
                    if ($amount >= 1000) {
                        $val = round($amount / 1000, 1);
                        return (floor($val) == $val ? (int)$val : $val) . 'k';
                    }
                    return (string) round($amount);
                }
            }

            // Platform Growth Metrics
            $growthData = $growth ?? collect();
            $sumUsers = (int) $growthData->sum('users');
            $sumBusinesses = (int) $growthData->sum('businesses');
            $totalNew = $sumUsers + $sumBusinesses;
            $rawMax = (int) $growthData->max(fn($x) => $x['users'] + $x['businesses']);
            $chartMax = max(5, (int) ceil($rawMax * 1.25));
            $gridTicks = [
                $chartMax,
                (int) round($chartMax * 0.67),
                (int) round($chartMax * 0.33),
                0
            ];
            $peakDayGrowth = $growthData->sortByDesc(fn($x) => $x['users'] + $x['businesses'])->first();

            // Orders & Revenue Metrics
            $revData = $revenueGrowth ?? collect();
            $sum7DayRevenue = (float) $revData->sum('revenue');
            $sum7DayOrders = (int) $revData->sum('orders');
            $sum7DayPaid = (int) $revData->sum('paid_orders');
            $rawRevMax = (float) $revData->max('revenue');
            if ($rawRevMax <= 0) {
                $revChartMax = 5000;
            } elseif ($rawRevMax <= 1000) {
                $revChartMax = 1000;
            } elseif ($rawRevMax <= 5000) {
                $revChartMax = (int) (ceil($rawRevMax / 1000) * 1000);
            } elseif ($rawRevMax <= 20000) {
                $revChartMax = (int) (ceil($rawRevMax / 5000) * 5000);
            } elseif ($rawRevMax <= 100000) {
                $revChartMax = (int) (ceil($rawRevMax / 10000) * 10000);
            } elseif ($rawRevMax <= 1000000) {
                $revChartMax = (int) (ceil($rawRevMax / 100000) * 100000);
            } else {
                $revChartMax = (int) (ceil($rawRevMax / 1000000) * 1000000);
            }
            $revGridTicks = [
                $revChartMax,
                (int) round($revChartMax * 0.67),
                (int) round($revChartMax * 0.33),
                0
            ];
            $peakDayRev = $revData->sortByDesc('revenue')->first();
            $avgOrderVal = $sum7DayPaid > 0 ? round($sum7DayRevenue / $sum7DayPaid, 2) : 0;

            // Lead Sources Data
            $leadSourceData = $leadSourceData ?? collect();
            $leadSourcesTotal = (int) $leadSourceData->sum('total_leads');
            $leadSourcesConverted = (int) $leadSourceData->sum('converted_leads');
            $leadSourcesActive = (int) $leadSourceData->sum('active_leads');
            $leadSourcesLost = (int) $leadSourceData->sum('lost_leads');
            $rawLeadMax = (int) ($leadSourceData->max('total_leads') ?? 0);
            if ($rawLeadMax <= 5) {
                $leadChartMax = 5;
            } elseif ($rawLeadMax <= 10) {
                $leadChartMax = 10;
            } elseif ($rawLeadMax <= 25) {
                $leadChartMax = 25;
            } elseif ($rawLeadMax <= 50) {
                $leadChartMax = 50;
            } else {
                $leadChartMax = (int) (ceil($rawLeadMax / 25) * 25);
            }
            $leadGridTicks = [
                $leadChartMax,
                (int) round($leadChartMax * 0.67),
                (int) round($leadChartMax * 0.33),
                0
            ];
            $topLeadSource = $leadSourceData->first();
            $leadOverallConvRate = $leadSourcesTotal > 0 ? round(($leadSourcesConverted / $leadSourcesTotal) * 100, 1) : 0;
        @endphp

        <!-- Chart Header with Live Switcher, Legend & Metric Badges -->
        <div class="chart-header-wrap">
            <div class="chart-title-group">
                <div class="chart-title-icon chart-title-icon-growth" id="chartIconGrowth">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="18" y1="20" x2="18" y2="10"></line>
                        <line x1="12" y1="20" x2="12" y2="4"></line>
                        <line x1="6" y1="20" x2="6" y2="14"></line>
                    </svg>
                </div>
                <div class="chart-title-icon chart-title-icon-revenue" id="chartIconRevenue" style="display:none;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                        <line x1="12" y1="1" x2="12" y2="23"></line>
                        <path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path>
                    </svg>
                </div>
                <div class="chart-title-icon chart-title-icon-leads" id="chartIconLeads" style="display:none;">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                        <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                    </svg>
                </div>
                <div>
                    <div class="chart-heading-text" id="chartHeadingText">7-Day Platform Growth</div>
                    <div class="chart-sub-text" id="chartSubText">Daily user & business registrations</div>
                </div>
            </div>

            <div class="chart-actions-area">
                <!-- Dual/Triple-Mode Analytics Switcher -->
                <div class="chart-tab-switcher" role="tablist">
                    <button type="button" class="chart-tab-btn active tab-growth" id="tabGrowthBtn" onclick="switchChartTab('growth')">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                        </svg>
                        <span>Platform Growth</span>
                    </button>
                    <button type="button" class="chart-tab-btn tab-revenue" id="tabRevenueBtn" onclick="switchChartTab('revenue')">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
                        </svg>
                        <span>Orders & Revenue</span>
                    </button>
                    <button type="button" class="chart-tab-btn tab-leads" id="tabLeadsBtn" onclick="switchChartTab('leads')">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                        </svg>
                        <span>Lead Sources</span>
                    </button>
                </div>

                <!-- Growth Badge -->
                <div class="chart-growth-badge" id="growthBadge" title="Combined additions across all tenants in the last 7 days">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <polyline points="23 6 13.5 15.5 8.5 10.5 1 18"></polyline>
                        <polyline points="17 6 23 6 23 12"></polyline>
                    </svg>
                    <span>+{{ number_format($totalNew) }} this week</span>
                </div>

                <!-- Revenue Badge -->
                <div class="chart-growth-badge chart-growth-badge-amber" id="revenueBadge" style="display:none;" title="Total paid revenue in the last 7 days: ₹{{ number_format($sum7DayRevenue, 2) }}">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                    </svg>
                    <span>₹{{ formatIndianCompact($sum7DayRevenue) }} ({{ $sum7DayOrders }} orders)</span>
                </div>

                <!-- Leads Badge -->
                <div class="chart-growth-badge chart-growth-badge-cyan" id="leadsBadge" style="display:none;" title="Total leads across all channels: {{ number_format($leadSourcesTotal) }}">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                        <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                    </svg>
                    <span>{{ number_format($leadSourcesTotal) }} {{ Str::plural('lead', $leadSourcesTotal) }} ({{ $leadOverallConvRate }}% conv.)</span>
                </div>

                <!-- Growth Legend -->
                <div class="chart-legend" id="growthLegend">
                    <span class="legend-pill legend-pill-users" title="Highlight user additions">
                        <span class="legend-dot legend-dot-users"></span>
                        <span>Users ({{ $sumUsers }})</span>
                    </span>
                    <span class="legend-pill legend-pill-biz" title="Highlight business additions">
                        <span class="legend-dot legend-dot-biz"></span>
                        <span>Businesses ({{ $sumBusinesses }})</span>
                    </span>
                </div>

                <!-- Revenue Legend -->
                <div class="chart-legend" id="revenueLegend" style="display:none;">
                    <span class="legend-pill" title="Daily Paid Revenue">
                        <span class="legend-dot legend-dot-revenue"></span>
                        <span>Revenue (₹{{ formatIndianCompact($sum7DayRevenue) }})</span>
                    </span>
                    <span class="legend-pill" title="Completed Orders Count">
                        <span class="legend-dot legend-dot-orders"></span>
                        <span>Orders ({{ $sum7DayOrders }})</span>
                    </span>
                </div>

                <!-- Leads Legend -->
                <div class="chart-legend" id="leadsLegend" style="display:none;">
                    <span class="legend-pill" title="Converted to customer">
                        <span class="legend-dot" style="background:#10b981;"></span>
                        <span>Converted ({{ $leadSourcesConverted }})</span>
                    </span>
                    <span class="legend-pill" title="Currently in pipeline">
                        <span class="legend-dot" style="background:#0284c7;"></span>
                        <span>Active ({{ $leadSourcesActive }})</span>
                    </span>
                    @if($leadSourcesLost > 0)
                    <span class="legend-pill" title="Lost / Dropped">
                        <span class="legend-dot" style="background:#94a3b8;"></span>
                        <span>Lost ({{ $leadSourcesLost }})</span>
                    </span>
                    @endif
                </div>
            </div>
        </div>

        <!-- STAGE 1: Platform Growth Chart -->
        <div class="chart-stage-container" id="stageGrowth">
            <div class="chart-gridlines">
                @foreach($gridTicks as $tick)
                <div class="grid-row">
                    <span class="grid-label">{{ $tick }}</span>
                </div>
                @endforeach
            </div>

            <div class="chart-columns">
                @foreach($growthData as $dayIndex => $day)
                @php
                    $dayTotal = (int) ($day['users'] + $day['businesses']);
                    $barHeightPct = $chartMax > 0 ? min(100, max(0, round(($dayTotal / $chartMax) * 100))) : 0;
                    $usersPct = $dayTotal > 0 ? round(($day['users'] / $dayTotal) * 100, 1) : 0;
                    $bizPct = $dayTotal > 0 ? round(($day['businesses'] / $dayTotal) * 100, 1) : 0;
                    $isToday = $loop->last;
                @endphp
                <div class="chart-column {{ $isToday ? 'is-today-col' : '' }}">
                    <div class="chart-tooltip">
                        <div class="tooltip-header">
                            <span>{{ $day['label'] }}</span>
                            @if($isToday)
                            <span class="tooltip-today-badge">Today</span>
                            @endif
                        </div>
                        <div class="tooltip-row">
                            <span class="tooltip-metric">
                                <span class="legend-dot legend-dot-users" style="width:6px;height:6px;"></span>
                                Users
                            </span>
                            <span class="tooltip-metric-val">{{ $day['users'] }}</span>
                        </div>
                        <div class="tooltip-row">
                            <span class="tooltip-metric">
                                <span class="legend-dot legend-dot-biz" style="width:6px;height:6px;"></span>
                                Businesses
                            </span>
                            <span class="tooltip-metric-val">{{ $day['businesses'] }}</span>
                        </div>
                        <div class="tooltip-row" style="margin-top:5px; padding-top:4px; border-top:1px dashed rgba(255,255,255,0.18);">
                            <span style="color:#94a3b8; font-weight:600;">Total</span>
                            <span style="font-weight:850; color:#38bdf8;">{{ $dayTotal }}</span>
                        </div>
                    </div>

                    <div class="bar-pillar-wrap">
                        @if($dayTotal > 0)
                            <span class="pillar-top-val">{{ $dayTotal }}</span>
                            <div class="bar-pillar" style="height: {{ max(10, $barHeightPct) }}%; animation-delay: {{ $loop->index * 0.07 }}s;">
                                @if($day['users'] > 0)
                                <div class="bar-seg bar-seg-users" style="height: {{ $usersPct }}%;"></div>
                                @endif
                                @if($day['businesses'] > 0)
                                <div class="bar-seg bar-seg-biz" style="height: {{ $bizPct }}%;"></div>
                                @endif
                            </div>
                        @else
                            <span class="pillar-top-val" style="opacity:0.4;">0</span>
                            <div class="bar-pillar-empty"></div>
                        @endif
                    </div>

                    <div class="column-footer">
                        <span class="column-day-label">{{ $day['label'] }}</span>
                        @if($isToday)
                        <span class="column-today-dot" title="Today"></span>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>
        </div>

        <!-- STAGE 2: Orders & Revenue Chart -->
        <div class="chart-stage-container" id="stageRevenue" style="display:none;">
            <div class="chart-gridlines">
                @foreach($revGridTicks as $tick)
                <div class="grid-row">
                    <span class="grid-label">₹{{ formatIndianCompact($tick) }}</span>
                </div>
                @endforeach
            </div>

            <div class="chart-columns">
                @foreach($revData as $dayIndex => $day)
                @php
                    $dayRev = (float) ($day['revenue'] ?? 0);
                    $dayOrders = (int) ($day['orders'] ?? 0);
                    $dayPaid = (int) ($day['paid_orders'] ?? 0);
                    $barHeightPct = $revChartMax > 0 ? min(100, max(0, round(($dayRev / $revChartMax) * 100))) : 0;
                    $isToday = $loop->last;
                @endphp
                <div class="chart-column {{ $isToday ? 'is-today-col' : '' }}">
                    <!-- Interactive Tooltip with EXACT amount and order stats on hover -->
                    <div class="chart-tooltip" style="min-width: 175px;">
                        <div class="tooltip-header">
                            <span>{{ $day['label'] }}</span>
                            @if($isToday)
                            <span class="tooltip-today-badge" style="background:rgba(245, 158, 11, 0.28); color:#f59e0b;">Today</span>
                            @endif
                        </div>
                        <div class="tooltip-row">
                            <span class="tooltip-metric">
                                <span class="legend-dot legend-dot-revenue" style="width:6px;height:6px;"></span>
                                Exact Revenue
                            </span>
                            <span class="tooltip-metric-val" style="color:#fde047; font-weight:850;">₹{{ number_format($dayRev, 2) }}</span>
                        </div>
                        <div class="tooltip-row">
                            <span class="tooltip-metric">
                                <span class="legend-dot legend-dot-orders" style="width:6px;height:6px;"></span>
                                Total Orders
                            </span>
                            <span class="tooltip-metric-val">{{ $dayOrders }}</span>
                        </div>
                        <div class="tooltip-row">
                            <span class="tooltip-metric">
                                <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="#10b981" stroke-width="3"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                Paid Orders
                            </span>
                            <span class="tooltip-metric-val" style="color:#6ee7b7;">{{ $dayPaid }}</span>
                        </div>
                        <div class="tooltip-row" style="margin-top:5px; padding-top:4px; border-top:1px dashed rgba(255,255,255,0.18);">
                            <span style="color:#94a3b8; font-weight:600;">Avg / Order</span>
                            <span style="font-weight:800; color:#ffffff;">₹{{ number_format($dayOrders > 0 ? ($dayRev / $dayOrders) : 0, 2) }}</span>
                        </div>
                    </div>

                    <div class="bar-pillar-wrap">
                        @if($dayRev > 0 || $dayOrders > 0)
                            <!-- Indian compact notation on top of pillar -->
                            <span class="pillar-top-val" style="color:#b45309;">₹{{ formatIndianCompact($dayRev) }}</span>
                            <div class="bar-pillar bar-pillar-revenue" style="height: {{ max(10, $barHeightPct) }}%; animation-delay: {{ $loop->index * 0.07 }}s;">
                                <div class="bar-seg bar-seg-revenue" style="height: 100%;"></div>
                            </div>
                        @else
                            <span class="pillar-top-val" style="opacity:0.4;">₹0</span>
                            <div class="bar-pillar-empty"></div>
                        @endif
                    </div>

                    <div class="column-footer">
                        <span class="column-day-label">{{ $day['label'] }}</span>
                        @if($isToday)
                        <span class="column-today-dot" style="background:#f59e0b; box-shadow:0 0 6px rgba(245, 158, 11, 0.6);" title="Today"></span>
                        @endif
                    </div>
                </div>
                @endforeach
            </div>
        </div>

        <!-- STAGE 3: Lead Sources Bar Chart -->
        <div class="chart-stage-container" id="stageLeads" style="display:none;">
            <div class="chart-gridlines">
                @foreach($leadGridTicks as $tick)
                <div class="grid-row">
                    <span class="grid-label">{{ $tick }}</span>
                </div>
                @endforeach
            </div>

            <div class="chart-columns">
                @forelse($leadSourceData as $source)
                @php
                    $totalCount = (int) $source->total_leads;
                    $barHeightPct = $leadChartMax > 0 ? min(100, max(0, round(($totalCount / $leadChartMax) * 100))) : 0;
                    $convPct = $totalCount > 0 ? round(($source->converted_leads / $totalCount) * 100, 1) : 0;
                    $activePct = $totalCount > 0 ? round(($source->active_leads / $totalCount) * 100, 1) : 0;
                    $lostPct = $totalCount > 0 ? round(($source->lost_leads / $totalCount) * 100, 1) : 0;
                @endphp
                <div class="chart-column">
                    <!-- Interactive Tooltip -->
                    <div class="chart-tooltip" style="min-width: 185px;">
                        <div class="tooltip-header">
                            <div style="display:flex; align-items:center; gap:6px;">
                                <span style="color:{{ $source->color }}; font-weight:800;">●</span>
                                <span>{{ $source->source_name }}</span>
                            </div>
                            <span class="tooltip-today-badge" style="background:{{ $source->bg_light }}; color:{{ $source->color }};">{{ $source->share_pct }}% Share</span>
                        </div>
                        <div class="tooltip-row">
                            <span class="tooltip-metric">
                                <span class="legend-dot" style="background:#10b981; width:6px; height:6px;"></span>
                                Converted
                            </span>
                            <span class="tooltip-metric-val" style="color:#6ee7b7; font-weight:800;">{{ $source->converted_leads }}</span>
                        </div>
                        <div class="tooltip-row">
                            <span class="tooltip-metric">
                                <span class="legend-dot" style="background:#38bdf8; width:6px; height:6px;"></span>
                                Active Pipeline
                            </span>
                            <span class="tooltip-metric-val" style="color:#7dd3fc; font-weight:800;">{{ $source->active_leads }}</span>
                        </div>
                        @if($source->lost_leads > 0)
                        <div class="tooltip-row">
                            <span class="tooltip-metric">
                                <span class="legend-dot" style="background:#94a3b8; width:6px; height:6px;"></span>
                                Lost / Dropped
                            </span>
                            <span class="tooltip-metric-val" style="color:#cbd5e1;">{{ $source->lost_leads }}</span>
                        </div>
                        @endif
                        <div class="tooltip-row" style="margin-top:5px; padding-top:4px; border-top:1px dashed rgba(255,255,255,0.18);">
                            <span style="color:#94a3b8; font-weight:600;">Conversion Rate</span>
                            <span style="font-weight:850; color:#34d399;">{{ $source->conversion_rate }}%</span>
                        </div>
                    </div>

                    <div class="bar-pillar-wrap">
                        @if($totalCount > 0)
                            <span class="pillar-top-val" style="color:{{ $source->color }}; font-weight:850;">{{ $totalCount }}</span>
                            <div class="bar-pillar bar-pillar-lead" style="height: {{ max(10, $barHeightPct) }}%; animation-delay: {{ $loop->index * 0.07 }}s; --source-gradient: {{ $source->gradient }};">
                                @if($source->converted_leads > 0)
                                <div class="bar-seg bar-seg-lead-converted" style="height: {{ $convPct }}%;" title="Converted: {{ $source->converted_leads }}"></div>
                                @endif
                                @if($source->active_leads > 0)
                                <div class="bar-seg bar-seg-lead-active" style="height: {{ $activePct }}%;" title="Active: {{ $source->active_leads }}"></div>
                                @endif
                                @if($source->lost_leads > 0)
                                <div class="bar-seg bar-seg-lead-lost" style="height: {{ $lostPct }}%;" title="Lost: {{ $source->lost_leads }}"></div>
                                @endif
                            </div>
                        @else
                            <span class="pillar-top-val" style="opacity:0.4;">0</span>
                            <div class="bar-pillar-empty"></div>
                        @endif
                    </div>

                    <div class="column-footer">
                        <span class="column-day-label" title="{{ $source->source_name }}" style="max-width: 80px; overflow: hidden; text-overflow: ellipsis;">{{ $source->source_name }}</span>
                        <span style="font-size:10px; font-weight:700; color:#94a3b8;">{{ $source->share_pct }}%</span>
                    </div>
                </div>
                @empty
                <div style="display:flex; align-items:center; justify-content:center; width:100%; height:180px; color:#94a3b8; font-size:13px; font-weight:600;">
                    No leads recorded in system.
                </div>
                @endforelse
            </div>
        </div>

        <!-- SUMMARY STRIP 1: Platform Growth Footer (eliminates blank space) -->
        <div class="chart-summary-strip" id="summaryGrowth">
            <div class="summary-stat-cell">
                <span class="summary-stat-label">7-Day Net Adds</span>
                <span class="summary-stat-val" style="color:#2563eb;">+{{ number_format($totalNew) }}</span>
                <span class="summary-stat-sub">New registrations</span>
            </div>
            <div class="summary-stat-cell">
                <span class="summary-stat-label">Daily Average</span>
                <span class="summary-stat-val">{{ round($totalNew / 7, 1) }}</span>
                <span class="summary-stat-sub">Additions / day</span>
            </div>
            <div class="summary-stat-cell">
                <span class="summary-stat-label">Peak Growth Day</span>
                <span class="summary-stat-val">{{ $peakDayGrowth['label'] ?? 'N/A' }}</span>
                <span class="summary-stat-sub">{{ (int)(($peakDayGrowth['users'] ?? 0) + ($peakDayGrowth['businesses'] ?? 0)) }} records</span>
            </div>
            <div class="summary-stat-cell">
                <span class="summary-stat-label">Tenant Mix</span>
                <span class="summary-stat-val">{{ $totalNew > 0 ? round(($sumBusinesses / $totalNew) * 100) : 0 }}%</span>
                <span class="summary-stat-sub">Businesses ratio</span>
            </div>
        </div>

        <!-- SUMMARY STRIP 2: Orders & Revenue Footer (eliminates blank space) -->
        <div class="chart-summary-strip" id="summaryRevenue" style="display:none;">
            <div class="summary-stat-cell" title="Exact: ₹{{ number_format($sum7DayRevenue, 2) }}">
                <span class="summary-stat-label">7-Day Gross</span>
                <span class="summary-stat-val" style="color:#d97706;">₹{{ formatIndianCompact($sum7DayRevenue) }}</span>
                <span class="summary-stat-sub">₹{{ number_format($sum7DayRevenue, 2) }}</span>
            </div>
            <div class="summary-stat-cell">
                <span class="summary-stat-label">Orders Placed</span>
                <span class="summary-stat-val">{{ number_format($sum7DayOrders) }}</span>
                <span class="summary-stat-sub">{{ $sum7DayPaid }} paid orders</span>
            </div>
            <div class="summary-stat-cell">
                <span class="summary-stat-label">Paid Success</span>
                <span class="summary-stat-val" style="color:#059669;">{{ $sum7DayOrders > 0 ? round(($sum7DayPaid / $sum7DayOrders) * 100).'%' : 'No orders' }}</span>
                <span class="summary-stat-sub">Conversion rate</span>
            </div>
            <div class="summary-stat-cell" title="Exact AOV: ₹{{ number_format($avgOrderVal, 2) }}">
                <span class="summary-stat-label">Avg Order Value</span>
                <span class="summary-stat-val">₹{{ formatIndianCompact($avgOrderVal) }}</span>
                <span class="summary-stat-sub">Per paid order</span>
            </div>
        </div>

        <!-- SUMMARY STRIP 3: Lead Sources Footer -->
        <div class="chart-summary-strip" id="summaryLeads" style="display:none;">
            <div class="summary-stat-cell">
                <span class="summary-stat-label">Total Leads</span>
                <span class="summary-stat-val" style="color:#0891b2;">{{ number_format($leadSourcesTotal) }}</span>
                <span class="summary-stat-sub">Across all channels</span>
            </div>
            <div class="summary-stat-cell">
                <span class="summary-stat-label">Top Lead Channel</span>
                <span class="summary-stat-val" style="color:#059669; font-size:14px; text-overflow:ellipsis; overflow:hidden; white-space:nowrap; max-width:140px;" title="{{ $topLeadSource->source_name ?? 'N/A' }}">
                    {{ $topLeadSource->source_name ?? 'N/A' }}
                </span>
                <span class="summary-stat-sub">{{ $topLeadSource->total_leads ?? 0 }} {{ Str::plural('lead', $topLeadSource->total_leads ?? 0) }} ({{ $topLeadSource->share_pct ?? 0 }}%)</span>
            </div>
            <div class="summary-stat-cell">
                <span class="summary-stat-label">Active Pipeline</span>
                <span class="summary-stat-val" style="color:#2563eb;">{{ number_format($leadSourcesActive) }}</span>
                <span class="summary-stat-sub">Open opportunities</span>
            </div>
            <div class="summary-stat-cell">
                <span class="summary-stat-label">Overall Conversion</span>
                <span class="summary-stat-val" style="color:#10b981;">{{ $leadOverallConvRate }}%</span>
                <span class="summary-stat-sub">{{ $leadSourcesConverted }} converted</span>
            </div>
        </div>
    </div>
    <div class="card modern-table-card recent-ai-card">
        <!-- Header -->
        <div class="section-header-wrap">
            <div class="section-title-group">
                <div class="section-icon-box section-icon-purple">
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"></path>
                    </svg>
                </div>
                <div>
                    <div class="section-main-title">Recent AI Operations</div>
                    <div class="section-sub-title">Live generation activity</div>
                </div>
            </div>
            <a href="{{ route('platform-admin.ai-requests.index') }}" class="section-header-btn">
                <span>View all</span>
                <span class="btn-arrow">&rarr;</span>
            </a>
        </div>

        <!-- Table -->
        <div class="table-wrap">
            <table class="modern-dash-table">
                <thead>
                    <tr>
                        <th>Operation & Tenant</th>
                        <th>Status</th>
                        <th style="text-align:right;">Tokens & Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($recentAi as $row)
                    @php
                        $genType = strtolower($row->generation_type ?? '');
                        $isImage = str_contains($genType, 'image');
                        $isVideo = str_contains($genType, 'video');
                        $viewUrl = !empty($row->ai_public_id) 
                            ? route('platform-admin.ai-requests.show', $row->ai_public_id) 
                            : route('platform-admin.ai-requests.index');
                        $statusClass = match(strtolower($row->status ?? '')) {
                            'completed', 'success' => 'status-completed',
                            'processing', 'pending', 'queued' => 'status-processing',
                            'failed', 'error' => 'status-failed',
                            default => 'status-pending'
                        };
                    @endphp
                    <tr>
                        <td>
                            <div style="display:flex; flex-direction:column; gap:3px;">
                                <div style="display:flex; align-items:center; gap:6px;">
                                    @if($isImage)
                                    <span class="media-kind-badge is-image" title="Image Generation">
                                        <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><path d="M21 15l-5-5L5 21"/></svg>
                                        Image
                                    </span>
                                    @elseif($isVideo)
                                    <span class="media-kind-badge is-video" title="Video Generation">
                                        <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2" ry="2"/></svg>
                                        Video
                                    </span>
                                    @else
                                    <span class="media-kind-badge is-other">
                                        <svg width="10" height="10" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/></svg>
                                        {{ ucfirst(str_replace('_', ' ', $row->generation_type ?? 'AI')) }}
                                    </span>
                                    @endif
                                </div>
                                <div style="font-size:12px; font-weight:700; color:var(--navy); margin-top:2px;">
                                    @if(!empty($row->business_public_id))
                                    <a href="{{ route('platform-admin.businesses.show', $row->business_public_id) }}" class="biz-name-link">
                                        {{ $row->business_name ?? 'Tenant' }}
                                    </a>
                                    @else
                                    <span>{{ $row->business_name ?? 'System' }}</span>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="dash-status-pill {{ $statusClass }}">
                                <span class="dash-status-dot"></span>
                                {{ $row->status }}
                            </span>
                        </td>
                        <td style="text-align:right;">
                            <div style="display:inline-flex; align-items:center; gap:8px; justify-content:flex-end;">
                                <div style="display:flex; flex-direction:column; align-items:flex-end;">
                                    @if(($row->total_tokens ?? 0) > 0)
                                    <span style="font-size:11px; font-weight:800; color:#475569;">{{ number_format($row->total_tokens) }} tok</span>
                                    @elseif(($row->credits_charged ?? 0) > 0)
                                    <span style="font-size:11px; font-weight:800; color:#7c3aed;">{{ $row->credits_charged }} cr</span>
                                    @else
                                    <span style="font-size:10px; color:var(--muted);">&mdash;</span>
                                    @endif
                                    @if(!empty($row->requested_at))
                                    <span style="font-size:10px; color:#94a3b8;">{{ \Carbon\Carbon::parse($row->requested_at)->diffForHumans(null, true) }}</span>
                                    @endif
                                </div>
                                <a href="{{ $viewUrl }}" class="dash-action-btn" title="View details">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                </a>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="3" style="text-align:center; padding:36px 16px;">
                            <div style="display:flex; flex-direction:column; align-items:center; justify-content:center; gap:8px; color:var(--muted);">
                                <div style="width:40px; height:40px; border-radius:12px; background:#f5f3ff; color:#a855f7; display:flex; align-items:center; justify-content:center;">
                                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 2v4M12 18v4M4.93 4.93l2.83 2.83M16.24 16.24l2.83 2.83M2 12h4M18 12h4M4.93 19.07l2.83-2.83M16.24 7.76l2.83-2.83"></path></svg>
                                </div>
                                <span style="font-size:12px; font-weight:600;">No AI activity recorded yet.</span>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Lead Sources Distribution & Pipeline Performance Bar Graph Card -->
<div class="card lead-sources-card" style="margin-top:16px;">
    <div class="section-header-wrap">
        <div class="section-title-group">
            <div class="section-icon-box" style="background:#ecfeff; color:#0891b2; border:1px solid #a5f3fc;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                    <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                </svg>
            </div>
            <div>
                <div class="section-main-title">Lead Sources Distribution & Performance</div>
                <div class="section-sub-title">Channel-wise lead volume, pipeline breakdown, and conversion success</div>
            </div>
        </div>
        <div style="display:flex; align-items:center; gap:10px;">
            <div class="chart-growth-badge chart-growth-badge-cyan">
                <span>{{ number_format($leadSourcesTotal) }} Total Leads</span>
            </div>
            <a href="javascript:void(0)" onclick="switchChartTab('leads'); window.scrollTo({top: document.querySelector('.growth-chart-card').offsetTop - 20, behavior: 'smooth'});" class="section-header-btn">
                <span>View Pillars</span>
                <span class="btn-arrow">&uarr;</span>
            </a>
        </div>
    </div>

    <div class="lead-sources-grid">
        <!-- Horizontal Bar Graph List -->
        <div>
            @forelse($leadSourceData as $source)
            <div class="source-bar-row">
                <div class="source-bar-meta">
                    <span class="source-bar-name">
                        <span class="source-icon-badge" style="background:{{ $source->bg_light }}; color:{{ $source->color }}; border:1px solid {{ $source->border }};">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                {!! $source->icon_svg !!}
                            </svg>
                        </span>
                        <span>{{ $source->source_name }}</span>
                    </span>
                    <div class="source-bar-stat">
                        <span style="font-size:13px; font-weight:800; color:var(--navy);">{{ number_format($source->total_leads) }} {{ Str::plural('lead', (int) $source->total_leads) }}</span>
                        <span style="font-size:11px; font-weight:700; color:{{ $source->color }}; background:{{ $source->bg_light }}; border:1px solid {{ $source->border }}; padding:2px 7px; border-radius:10px;">
                            {{ $source->share_pct }}%
                        </span>
                    </div>
                </div>
                <!-- Stacked Progress Bar -->
                <div class="source-track" title="Total: {{ $source->total_leads }} | Converted: {{ $source->converted_leads }} | Active: {{ $source->active_leads }} | Lost: {{ $source->lost_leads }}">
                    @php
                        $barFillWidth = $leadSourcesTotal > 0 ? round(($source->total_leads / $leadSourcesTotal) * 100, 1) : 0;
                    @endphp
                    <div class="source-fill" style="width: {{ $barFillWidth }}%; background: {{ $source->gradient }};"></div>
                </div>
                <div style="display:flex; align-items:center; justify-content:space-between; margin-top:5px; font-size:11px; color:#64748b;">
                    <div style="display:flex; align-items:center; gap:12px;">
                        <span><strong style="color:#059669;">{{ $source->converted_leads }}</strong> converted</span>
                        <span><strong style="color:#0284c7;">{{ $source->active_leads }}</strong> active</span>
                        @if($source->lost_leads > 0)
                        <span><strong style="color:#94a3b8;">{{ $source->lost_leads }}</strong> lost</span>
                        @endif
                    </div>
                    <div>
                        <span>Conv. Rate: <strong style="color:{{ $source->conversion_rate >= 15 ? '#059669' : '#334155' }};">{{ $source->conversion_rate }}%</strong></span>
                    </div>
                </div>
            </div>
            @empty
            <div style="text-align:center; padding:24px; color:#94a3b8; font-size:13px;">
                No lead sources recorded yet.
            </div>
            @endforelse
        </div>

        <!-- 4-Stat KPI Summary Box -->
        <div class="source-kpi-box">
            <div style="font-size:13px; font-weight:800; color:var(--navy); margin-bottom:4px; display:flex; align-items:center; justify-content:space-between;">
                <span>Source Health Overview</span>
                <span style="font-size:11px; font-weight:700; color:#0891b2; background:#ecfeff; border:1px solid #a5f3fc; padding:2px 8px; border-radius:12px;">Live</span>
            </div>
            
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:10px;">
                <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:10px; padding:12px;">
                    <div style="font-size:11px; color:#64748b; font-weight:600;">Total Channels</div>
                    <div style="font-size:20px; font-weight:850; color:#0891b2; margin-top:2px;">{{ count($leadSourceData) }}</div>
                    <div style="font-size:10px; color:#94a3b8; margin-top:2px;">Distinct sources</div>
                </div>
                <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:10px; padding:12px;">
                    <div style="font-size:11px; color:#64748b; font-weight:600;">Converted Volume</div>
                    <div style="font-size:20px; font-weight:850; color:#059669; margin-top:2px;">{{ number_format($leadSourcesConverted) }}</div>
                    <div style="font-size:10px; color:#94a3b8; margin-top:2px;">{{ $leadOverallConvRate }}% of total</div>
                </div>
                <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:10px; padding:12px;">
                    <div style="font-size:11px; color:#64748b; font-weight:600;">Active Pipeline</div>
                    <div style="font-size:20px; font-weight:850; color:#0284c7; margin-top:2px;">{{ number_format($leadSourcesActive) }}</div>
                    <div style="font-size:10px; color:#94a3b8; margin-top:2px;">In progress</div>
                </div>
                <div style="background:#ffffff; border:1px solid #e2e8f0; border-radius:10px; padding:12px;">
                    <div style="font-size:11px; color:#64748b; font-weight:600;">Top Driver</div>
                    <div style="font-size:14px; font-weight:850; color:var(--navy); margin-top:4px; text-overflow:ellipsis; overflow:hidden; white-space:nowrap;" title="{{ $topLeadSource->source_name ?? 'None' }}">
                        {{ $topLeadSource->source_name ?? 'None' }}
                    </div>
                    <div style="font-size:10px; color:#059669; font-weight:700; margin-top:2px;">
                        {{ $topLeadSource->share_pct ?? 0 }}% of all leads
                    </div>
                </div>
            </div>

            <div style="font-size:11px; color:#64748b; background:#f1f5f9; padding:10px 12px; border-radius:8px; border-left:3px solid #0891b2; margin-top:4px;">
                WhatsApp & Direct Inquiries lead the volume. Converted leads represent qualified customer onboarding.
            </div>
        </div>
    </div>
</div>

<!-- Recently Registered Businesses -->
<div class="card modern-table-card recent-biz-card" style="margin-top:16px;">
    <!-- Header -->
    <div class="section-header-wrap">
        <div class="section-title-group">
            <div class="section-icon-box section-icon-blue">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                    <rect x="4" y="2" width="16" height="20" rx="2" ry="2"></rect>
                    <path d="M9 22v-4h6v4"></path>
                    <path d="M8 6h.01"></path>
                    <path d="M16 6h.01"></path>
                    <path d="M12 6h.01"></path>
                    <path d="M12 10h.01"></path>
                    <path d="M12 14h.01"></path>
                    <path d="M16 10h.01"></path>
                    <path d="M16 14h.01"></path>
                    <path d="M8 10h.01"></path>
                    <path d="M8 14h.01"></path>
                </svg>
            </div>
            <div>
                <div class="section-main-title">Recently Registered Businesses</div>
                <div class="section-sub-title">New tenant organizations onboarded to Autobluetick</div>
            </div>
        </div>
        <div>
            <a href="{{ route('platform-admin.businesses.index') }}" class="section-header-btn">
                <span>View all businesses</span>
                <span class="btn-arrow">&rarr;</span>
            </a>
        </div>
    </div>

    <!-- Table -->
    <div class="table-wrap">
        <table class="modern-dash-table">
            <thead>
                <tr>
                    <th>Business</th>
                    <th>Account Owner</th>
                    <th>Status</th>
                    <th>Branches</th>
                    <th>Registered</th>
                    <th style="text-align:right;">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($recentBusinesses as $row)
                @php
                    $initial = strtoupper(substr($row->name ?? 'B', 0, 1));
                    $colors = [
                        ['#1677ff', '#38bdf8'],
                        ['#8b5cf6', '#c084fc'],
                        ['#059669', '#34d399'],
                        ['#d97706', '#fbbf24'],
                        ['#e11d48', '#fb7185'],
                        ['#0284c7', '#38bdf8'],
                    ];
                    $colorPair = $colors[ord($initial) % count($colors)];
                    $statusClass = match(strtolower($row->status ?? '')) {
                        'active' => 'status-active',
                        'suspended', 'inactive', 'failed' => 'status-failed',
                        default => 'status-pending'
                    };
                    $branchesNum = $row->branch_count ?? 1;
                @endphp
                <tr>
                    <td>
                        <div style="display:flex; align-items:center; gap:12px;">
                            <div class="biz-avatar" style="background: linear-gradient(135deg, {{ $colorPair[0] }} 0%, {{ $colorPair[1] }} 100%);">
                                {{ $initial }}
                            </div>
                            <div style="display:flex; flex-direction:column;">
                                <a href="{{ route('platform-admin.businesses.show', $row->public_id) }}" class="biz-name-link" style="font-size:13px; font-weight:800; color:var(--navy);">
                                    {{ $row->name }}
                                </a>
                                <span style="font-size:10px; color:#94a3b8; font-family:monospace; margin-top:2px;">
                                    #{{ substr($row->public_id, 0, 10) }}
                                </span>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div style="display:flex; align-items:center; gap:8px;">
                            <div style="width:26px; height:26px; border-radius:50%; background:#f1f5f9; color:#475569; display:inline-flex; align-items:center; justify-content:center; flex-shrink:0;">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path><circle cx="12" cy="7" r="4"></circle></svg>
                            </div>
                            <div style="display:flex; flex-direction:column;">
                                <span style="font-size:12px; font-weight:700; color:#1e293b;">{{ $row->owner_name ?? 'Not Assigned' }}</span>
                                @if(!empty($row->owner_email))
                                <span style="font-size:10px; color:#94a3b8;">{{ $row->owner_email }}</span>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="dash-status-pill {{ $statusClass }}">
                            <span class="dash-status-dot"></span>
                            {{ $row->status }}
                        </span>
                    </td>
                    <td>
                        <span style="display:inline-flex; align-items:center; gap:5px; font-size:11px; font-weight:750; color:#334155; background:#f1f5f9; padding:3px 9px; border-radius:12px; border:1px solid #e2e8f0;">
                            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><path d="M6 3v12"/><circle cx="18" cy="6" r="3"/><circle cx="6" cy="18" r="3"/><path d="M18 9a9 9 0 0 1-9 9"/></svg>
                            {{ $branchesNum }} {{ $branchesNum == 1 ? 'branch' : 'branches' }}
                        </span>
                    </td>
                    <td>
                        <div style="display:flex; flex-direction:column; gap:2px;">
                            <span style="font-size:11px; font-weight:700; color:#334155;">
                                {{ \Carbon\Carbon::parse($row->created_at)->format('d M Y') }}
                            </span>
                            <span style="font-size:10px; color:#94a3b8;">
                                {{ \Carbon\Carbon::parse($row->created_at)->diffForHumans() }}
                            </span>
                        </div>
                    </td>
                    <td style="text-align:right;">
                        <a href="{{ route('platform-admin.businesses.show', $row->public_id) }}" class="dash-action-btn" title="View Business Governance">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M5 12h14"></path>
                                <path d="M12 5l7 7-7 7"></path>
                            </svg>
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="text-align:center; padding:36px 16px;">
                        <div style="display:flex; flex-direction:column; align-items:center; justify-content:center; gap:8px; color:var(--muted);">
                            <div style="width:40px; height:40px; border-radius:12px; background:#eff6ff; color:#3b82f6; display:flex; align-items:center; justify-content:center;">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="2" width="16" height="20" rx="2" ry="2"></rect><path d="M9 22v-4h6v4"></path></svg>
                            </div>
                            <span style="font-size:12px; font-weight:600;">No businesses registered yet.</span>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<script>
function switchChartTab(tab) {
    const isGrowth = (tab === 'growth');
    const isRev = (tab === 'revenue');
    const isLeads = (tab === 'leads');

    const growthBtn = document.getElementById('tabGrowthBtn');
    const revBtn = document.getElementById('tabRevenueBtn');
    const leadsBtn = document.getElementById('tabLeadsBtn');

    const growthIcon = document.getElementById('chartIconGrowth');
    const revIcon = document.getElementById('chartIconRevenue');
    const leadsIcon = document.getElementById('chartIconLeads');

    const headingText = document.getElementById('chartHeadingText');
    const subText = document.getElementById('chartSubText');

    const growthBadge = document.getElementById('growthBadge');
    const revBadge = document.getElementById('revenueBadge');
    const leadsBadge = document.getElementById('leadsBadge');

    const growthLegend = document.getElementById('growthLegend');
    const revLegend = document.getElementById('revenueLegend');
    const leadsLegend = document.getElementById('leadsLegend');

    const stageGrowth = document.getElementById('stageGrowth');
    const stageRevenue = document.getElementById('stageRevenue');
    const stageLeads = document.getElementById('stageLeads');

    const summaryGrowth = document.getElementById('summaryGrowth');
    const summaryRevenue = document.getElementById('summaryRevenue');
    const summaryLeads = document.getElementById('summaryLeads');

    if (growthBtn) growthBtn.classList.toggle('active', isGrowth);
    if (revBtn) revBtn.classList.toggle('active', isRev);
    if (leadsBtn) leadsBtn.classList.toggle('active', isLeads);

    if (growthIcon) growthIcon.style.display = isGrowth ? 'flex' : 'none';
    if (revIcon) revIcon.style.display = isRev ? 'flex' : 'none';
    if (leadsIcon) leadsIcon.style.display = isLeads ? 'flex' : 'none';

    if (headingText) {
        if (isLeads) {
            headingText.textContent = 'Lead Sources Distribution';
        } else if (isRev) {
            headingText.textContent = '7-Day Orders & Revenue';
        } else {
            headingText.textContent = '7-Day Platform Growth';
        }
    }
    if (subText) {
        if (isLeads) {
            subText.textContent = 'Channel-wise intake, pipeline status & conversion volume';
        } else if (isRev) {
            subText.textContent = 'Daily revenue & completed order volume';
        } else {
            subText.textContent = 'Daily user & business registrations';
        }
    }

    if (growthBadge) growthBadge.style.display = isGrowth ? 'inline-flex' : 'none';
    if (revBadge) revBadge.style.display = isRev ? 'inline-flex' : 'none';
    if (leadsBadge) leadsBadge.style.display = isLeads ? 'inline-flex' : 'none';

    if (growthLegend) growthLegend.style.display = isGrowth ? 'flex' : 'none';
    if (revLegend) revLegend.style.display = isRev ? 'flex' : 'none';
    if (leadsLegend) leadsLegend.style.display = isLeads ? 'flex' : 'none';

    if (stageGrowth) stageGrowth.style.display = isGrowth ? 'block' : 'none';
    if (stageRevenue) stageRevenue.style.display = isRev ? 'block' : 'none';
    if (stageLeads) stageLeads.style.display = isLeads ? 'block' : 'none';

    if (summaryGrowth) summaryGrowth.style.display = isGrowth ? 'grid' : 'none';
    if (summaryRevenue) summaryRevenue.style.display = isRev ? 'grid' : 'none';
    if (summaryLeads) summaryLeads.style.display = isLeads ? 'grid' : 'none';

    try {
        localStorage.setItem('admin_dash_active_chart', tab);
    } catch(e) {}
}
window.switchChartTab = switchChartTab;

document.addEventListener('DOMContentLoaded', function () {
    // Determine active chart tab (leads, revenue, or growth from localStorage/hash)
    const savedTab = (function() {
        try {
            return localStorage.getItem('admin_dash_active_chart') || 'revenue';
        } catch(e) {
            return 'revenue';
        }
    })();
    if (window.location.hash === '#growth') {
        switchChartTab('growth');
    } else if (window.location.hash === '#leads' || window.location.hash === '#lead-sources') {
        switchChartTab('leads');
    } else if (window.location.hash === '#revenue' || window.location.hash === '#orders-revenue') {
        switchChartTab('revenue');
    } else {
        switchChartTab(savedTab);
    }

    // Dynamic spotlight tracking for all modern cards
    const spotlightCards = document.querySelectorAll('.growth-chart-card, .lead-sources-card, .recent-ai-card, .recent-biz-card');

    spotlightCards.forEach(function(card) {
        card.addEventListener('mouseenter', function() {
            card.classList.add('has-pointer');
        });

        card.addEventListener('mouseleave', function() {
            card.classList.remove('has-pointer');
        });

        card.addEventListener('mousemove', function(e) {
            const rect = card.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;
            card.style.setProperty('--mouse-x', x + 'px');
            card.style.setProperty('--mouse-y', y + 'px');
        });
    });

    // Legend hover highlights for growth chart
    const chartCard = document.querySelector('.growth-chart-card');
    if (chartCard) {
        const legendUsers = chartCard.querySelector('.legend-pill-users');
        const legendBiz = chartCard.querySelector('.legend-pill-biz');

        if (legendUsers) {
            legendUsers.addEventListener('mouseenter', () => chartCard.classList.add('highlight-users'));
            legendUsers.addEventListener('mouseleave', () => chartCard.classList.remove('highlight-users'));
        }
        if (legendBiz) {
            legendBiz.addEventListener('mouseenter', () => chartCard.classList.add('highlight-biz'));
            legendBiz.addEventListener('mouseleave', () => chartCard.classList.remove('highlight-biz'));
        }
    }
});
</script>
@endsection

