@extends('admin-panel.layout')
@section('title', 'Reports Hub')

@section('content')
<style>
/* Modern Glass & Reports Catalog Styles */
:root {
    --rep-blue: #1677ff;
    --rep-cyan: #0891b2;
    --rep-emerald: #059669;
    --rep-amber: #d97706;
    --rep-purple: #7c3aed;
    --rep-rose: #e11d48;
    --rep-navy: #061a3a;
}

.reports-hub-header {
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
    background: #ecfeff;
    color: #0891b2;
    font-size: 12px;
    font-weight: 700;
    border: 1px solid #a5f3fc;
    margin-bottom: 8px;
}

/* KPI Overview Cards */
.kpi-reports-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 16px;
    margin-bottom: 28px;
}
.kpi-reports-card {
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
    transition: all 0.25s ease;
}
.kpi-reports-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 24px rgba(6, 26, 58, 0.08);
}
.kpi-reports-card.card-blue {
    border-left: 4px solid #1677ff;
    background: linear-gradient(145deg, #ffffff 0%, #eff6ff 100%);
}
.kpi-reports-card.card-green {
    border-left: 4px solid #059669;
    background: linear-gradient(145deg, #ffffff 0%, #ecfdf5 100%);
}
.kpi-reports-card.card-cyan {
    border-left: 4px solid #0891b2;
    background: linear-gradient(145deg, #ffffff 0%, #ecfeff 100%);
}
.kpi-reports-card.card-amber {
    border-left: 4px solid #d97706;
    background: linear-gradient(145deg, #ffffff 0%, #fffbeb 100%);
}
.kpi-reports-card .card-label {
    font-size: 13px;
    font-weight: 700;
    color: var(--navy);
}
.kpi-reports-card .kpi-num {
    font-size: 28px;
    font-weight: 850;
    color: var(--navy);
    line-height: 1.1;
    margin: 8px 0 6px;
}
.kpi-reports-card .kpi-sub {
    font-size: 11px;
    font-weight: 700;
    padding: 3px 8px;
    border-radius: 8px;
    width: fit-content;
}
.card-blue .kpi-sub { color: #0369a1; background: #e0f2fe; }
.card-green .kpi-sub { color: #065f46; background: #d1fae5; }
.card-cyan .kpi-sub { color: #0e7490; background: #cffafe; }
.card-amber .kpi-sub { color: #92400e; background: #fef3c7; }

/* ==========================================================================
   REPORT CARDS CATALOG GRID
   ========================================================================== */
.report-catalog-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 22px;
    margin-bottom: 28px;
}

.report-catalog-card {
    position: relative;
    background: #ffffff;
    border: 1px solid #e3eaf4;
    border-radius: 18px;
    padding: 24px;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    box-shadow: 0 4px 18px rgba(6, 26, 58, 0.04);
    text-decoration: none;
    transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
    cursor: pointer;
    overflow: hidden;
}
.report-catalog-card::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    height: 4px;
    background: var(--card-top-gradient, linear-gradient(90deg, #0891b2, #06b6d4));
    opacity: 0.8;
    transition: height 0.25s ease, opacity 0.25s ease;
}
.report-catalog-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 16px 36px rgba(6, 26, 58, 0.1);
    border-color: #cbd5e1;
}
.report-catalog-card:hover::before {
    height: 6px;
    opacity: 1;
}

.report-catalog-card.card-source-wise {
    --card-top-gradient: linear-gradient(90deg, #0891b2 0%, #10b981 100%);
}
.report-catalog-card.card-funnel {
    --card-top-gradient: linear-gradient(90deg, #7c3aed 0%, #6366f1 100%);
}
.report-catalog-card.card-tenant {
    --card-top-gradient: linear-gradient(90deg, #1677ff 0%, #0284c7 100%);
}
.report-catalog-card.card-trends {
    --card-top-gradient: linear-gradient(90deg, #d97706 0%, #f59e0b 100%);
}
.report-catalog-card.card-quality {
    --card-top-gradient: linear-gradient(90deg, #e11d48 0%, #f43f5e 100%);
}

.card-head-area {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 12px;
    margin-bottom: 14px;
}
.card-icon-wrap {
    width: 46px;
    height: 46px;
    border-radius: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.06);
    flex-shrink: 0;
}
.card-type-badge {
    font-size: 11px;
    font-weight: 750;
    padding: 3px 9px;
    border-radius: 12px;
    letter-spacing: 0.2px;
}

.card-title-text {
    font-size: 17px;
    font-weight: 850;
    color: var(--navy);
    line-height: 1.25;
    margin-bottom: 6px;
}
.card-desc-text {
    font-size: 12.5px;
    color: #64748b;
    line-height: 1.45;
    margin-bottom: 18px;
}

.card-preview-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 7px;
    margin-bottom: 20px;
}
.preview-chip {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    font-size: 11px;
    font-weight: 700;
    padding: 3px 8px;
    border-radius: 8px;
    background: #f1f5f9;
    color: #334155;
    border: 1px solid #e2e8f0;
}

.card-cta-footer {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding-top: 14px;
    border-top: 1px solid #f1f5f9;
}
.card-cta-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 13px;
    font-weight: 800;
    color: #0891b2;
    transition: gap 0.2s ease, color 0.2s ease;
}
.report-catalog-card:hover .card-cta-btn {
    gap: 10px;
    color: #0e7490;
}

.report-catalog-card.card-coming-soon {
    cursor: default;
    opacity: 0.95;
}
.report-catalog-card.card-coming-soon:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 22px rgba(6, 26, 58, 0.06);
    border-color: #e2e8f0;
}
.report-catalog-card.card-coming-soon:hover::before {
    height: 4px;
    opacity: 0.8;
}

.coming-soon-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 11.5px;
    font-weight: 750;
    color: #64748b;
    background: #f1f5f9;
    padding: 4px 11px;
    border-radius: 20px;
    border: 1px solid #cbd5e1;
    letter-spacing: 0.3px;
}
</style>

<div class="reports-hub-wrapper">
    <!-- Header -->
    <div class="reports-hub-header">
        <div>
            <div class="page-badge-pill">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                <span>Reports Directory</span>
            </div>
            <h1 class="title" style="font-size: 26px; color: var(--navy);">Performance &amp; Intelligence Reports</h1>
            <div class="subtitle">
                Select a report card below to open its dedicated analysis page with custom filters and data export.
            </div>
        </div>
    </div>

    <!-- Global Executive KPI Summary Cards -->
    <div class="kpi-reports-grid">
        <div class="kpi-reports-card card-blue">
            <div class="card-label">Total Leads Intake</div>
            <div class="kpi-num">{{ number_format($totalLeads) }}</div>
            <div class="kpi-sub">Across all sources</div>
        </div>

        <div class="kpi-reports-card card-green">
            <div class="card-label">Converted Volume</div>
            <div class="kpi-num">{{ number_format($convertedLeads) }}</div>
            <div class="kpi-sub">{{ $overallConversionRate }}% Overall Conv. Rate</div>
        </div>

        <div class="kpi-reports-card card-cyan">
            <div class="card-label">Active Pipeline</div>
            <div class="kpi-num">{{ number_format($activeLeads) }}</div>
            <div class="kpi-sub">In negotiation / open</div>
        </div>

        <div class="kpi-reports-card card-amber">
            <div class="card-label">Top Channel Driver</div>
            <div class="kpi-num" style="font-size:20px; text-overflow:ellipsis; overflow:hidden; white-space:nowrap;" title="{{ $topVolumeSource->source_name ?? 'N/A' }}">
                {{ $topVolumeSource->source_name ?? 'N/A' }}
            </div>
            <div class="kpi-sub">{{ $topVolumeSource->total_leads ?? 0 }} leads recorded</div>
        </div>
    </div>

    <!-- Section Subheading -->
    <div style="margin-bottom:16px;">
        <h2 style="font-size:18px; font-weight:850; color:var(--navy); margin-bottom:4px;">Available Reports</h2>
        <div style="font-size:13px; color:#64748b;">Click on any report to view its dedicated performance metrics and date filters:</div>
    </div>

    <!-- ======================================================================
         REPORT CARDS GRID (Opens separate pages on click)
         ====================================================================== -->
    <div class="report-catalog-grid">
        <!-- Card 1: Source-Wise Leads Report -->
        <a href="{{ route('platform-admin.reports.source-wise') }}" class="report-catalog-card card-source-wise">
            <div>
                <div class="card-head-area">
                    <div class="card-icon-wrap" style="background:#ecfeff; color:#0891b2; border:1px solid #a5f3fc;">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                            <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"></polygon>
                        </svg>
                    </div>
                    <span class="card-type-badge" style="background:#ecfeff; color:#0891b2; border:1px solid #a5f3fc;">
                        Lead Attribution
                    </span>
                </div>

                <div class="card-title-text">Source-Wise Leads Report</div>
                <div class="card-desc-text">
                    Complete intake attribution, market share percentages, conversion volume, and active pipeline across WhatsApp, Meta Lead Ads, Website, and Manual sources.
                </div>

                <div class="card-preview-chips">
                    <span class="preview-chip">
                        <strong style="color:#0891b2;">{{ $sourceCount }}</strong> Channels Active
                    </span>
                    <span class="preview-chip">
                        Top: <strong style="color:#059669;">{{ $topVolumeSource->source_name ?? 'WhatsApp' }}</strong>
                    </span>
                    <span class="preview-chip">
                        <strong style="color:#059669;">{{ $overallConversionRate }}%</strong> Conv. Rate
                    </span>
                </div>
            </div>

            <div class="card-cta-footer">
                <span style="font-size:12px; color:#64748b; font-weight:600;">Detailed Attribution Table</span>
                <span class="card-cta-btn">
                    <span>Open Report</span>
                    <span>&rarr;</span>
                </span>
            </div>
        </a>

        <!-- Card 2: Pipeline & Status Funnel Report -->
        <div class="report-catalog-card card-funnel card-coming-soon">
            <div>
                <div class="card-head-area">
                    <div class="card-icon-wrap" style="background:#faf5ff; color:#7c3aed; border:1px solid #e9d5ff;">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                            <polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline>
                        </svg>
                    </div>
                    <span class="card-type-badge" style="background:#faf5ff; color:#7c3aed; border:1px solid #e9d5ff;">
                        Funnel Analytics
                    </span>
                </div>

                <div class="card-title-text">Pipeline &amp; Status Funnel Report</div>
                <div class="card-desc-text">
                    Funnel conversion progression across sales pipeline stages (New, Contacted, Qualified, In Negotiation, Won, and Lost drop-offs).
                </div>

                <div class="card-preview-chips">
                    <span class="preview-chip">
                        <strong style="color:#7c3aed;">{{ $stageCount }}</strong> Workflow Stages
                    </span>
                    <span class="preview-chip">
                        <strong style="color:#0284c7;">{{ number_format($activeLeads) }}</strong> Active in Funnel
                    </span>
                    <span class="preview-chip">
                        <strong style="color:#059669;">{{ number_format($convertedLeads) }}</strong> Won
                    </span>
                </div>
            </div>

            <div class="card-cta-footer">
                <span style="font-size:12px; color:#64748b; font-weight:600;">Stage Drop-off Analysis</span>
                <span class="coming-soon-badge">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                    <span>Coming Soon</span>
                </span>
            </div>
        </div>

        <!-- Card 3: Organization & Business Breakdown -->
        <div class="report-catalog-card card-tenant card-coming-soon">
            <div>
                <div class="card-head-area">
                    <div class="card-icon-wrap" style="background:#eff6ff; color:#1677ff; border:1px solid #bfdbfe;">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="4" y="2" width="16" height="20" rx="2"></rect>
                            <line x1="9" y1="22" x2="9" y2="18"></line>
                            <line x1="15" y1="22" x2="15" y2="18"></line>
                        </svg>
                    </div>
                    <span class="card-type-badge" style="background:#eff6ff; color:#1677ff; border:1px solid #bfdbfe;">
                        Multi-Tenant
                    </span>
                </div>

                <div class="card-title-text">Organization &amp; Tenant Reports</div>
                <div class="card-desc-text">
                    Multi-tenant lead distributions comparing lead intake, conversion volume, and tenant branch penetration across registered organizations.
                </div>

                <div class="card-preview-chips">
                    <span class="preview-chip">
                        <strong style="color:#1677ff;">{{ $tenantCount }}</strong> Organizations
                    </span>
                    <span class="preview-chip">
                        <strong style="color:#0891b2;">{{ number_format($totalLeads) }}</strong> Total Leads
                    </span>
                </div>
            </div>

            <div class="card-cta-footer">
                <span style="font-size:12px; color:#64748b; font-weight:600;">Tenant Partitioning</span>
                <span class="coming-soon-badge">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                    <span>Coming Soon</span>
                </span>
            </div>
        </div>

        <!-- Card 4: Lead Acquisition & Growth Trends -->
        <div class="report-catalog-card card-trends card-coming-soon">
            <div>
                <div class="card-head-area">
                    <div class="card-icon-wrap" style="background:#fffbeb; color:#d97706; border:1px solid #fde68a;">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="18" y1="20" x2="18" y2="10"></line>
                            <line x1="12" y1="20" x2="12" y2="4"></line>
                            <line x1="6" y1="20" x2="6" y2="14"></line>
                        </svg>
                    </div>
                    <span class="card-type-badge" style="background:#fffbeb; color:#d97706; border:1px solid #fde68a;">
                        Acquisition Velocity
                    </span>
                </div>

                <div class="card-title-text">Lead Acquisition Trends Report</div>
                <div class="card-desc-text">
                    14-day daily acquisition trajectory, incoming registration velocity, day-by-day conversion tracking, and peak intake momentum.
                </div>

                <div class="card-preview-chips">
                    <span class="preview-chip">
                        <strong style="color:#d97706;">14-Day</strong> Trajectory
                    </span>
                    <span class="preview-chip">
                        <strong style="color:#059669;">+{{ $recent7DayLeads }}</strong> This Week
                    </span>
                </div>
            </div>

            <div class="card-cta-footer">
                <span style="font-size:12px; color:#64748b; font-weight:600;">Daily Trajectory Table</span>
                <span class="coming-soon-badge">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                    <span>Coming Soon</span>
                </span>
            </div>
        </div>

        <!-- Card 5: AI Temperature & Quality Intelligence -->
        <div class="report-catalog-card card-quality card-coming-soon">
            <div>
                <div class="card-head-area">
                    <div class="card-icon-wrap" style="background:#fff1f2; color:#e11d48; border:1px solid #fecdd3;">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                            <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon>
                        </svg>
                    </div>
                    <span class="card-type-badge" style="background:#fff1f2; color:#e11d48; border:1px solid #fecdd3;">
                        AI Intelligence
                    </span>
                </div>

                <div class="card-title-text">AI Lead Quality &amp; Intent Report</div>
                <div class="card-desc-text">
                    AI Temperature classification isolating HOT high-intent buyers, warm opportunities, and lead scores for priority follow-up.
                </div>

                <div class="card-preview-chips">
                    <span class="preview-chip" style="background:#fef2f2; color:#dc2626; border-color:#fecaca;">
                        🔥 <strong>{{ number_format($hotLeads) }}</strong> HOT Leads
                    </span>
                    <span class="preview-chip">
                        Priority Segmented
                    </span>
                </div>
            </div>

            <div class="card-cta-footer">
                <span style="font-size:12px; color:#64748b; font-weight:600;">High-Intent Attribution</span>
                <span class="coming-soon-badge">
                    <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                    <span>Coming Soon</span>
                </span>
            </div>
        </div>
    </div>
</div>
@endsection
