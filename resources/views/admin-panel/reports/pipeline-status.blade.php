@extends('admin-panel.layout')
@section('title', 'Pipeline & Status Funnel Report')

@section('content')
<style>
/* Modern Glass & Reports Styles */
:root {
    --rep-blue: #1677ff;
    --rep-cyan: #0891b2;
    --rep-emerald: #059669;
    --rep-amber: #d97706;
    --rep-purple: #7c3aed;
    --rep-navy: #061a3a;
}

.report-page-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    flex-wrap: wrap;
    gap: 16px;
    margin-bottom: 20px;
}

.back-link-btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 13px;
    font-weight: 700;
    color: #475569;
    background: #ffffff;
    border: 1px solid #cbd5e1;
    padding: 6px 14px;
    border-radius: 10px;
    margin-bottom: 12px;
    transition: all 0.2s ease;
    box-shadow: 0 1px 3px rgba(0,0,0,0.04);
}
.back-link-btn:hover {
    color: #7c3aed;
    border-color: #7c3aed;
    background: #faf5ff;
    transform: translateX(-2px);
}

.header-actions {
    display: flex;
    align-items: center;
    gap: 10px;
    flex-wrap: wrap;
}

.btn-export {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    background: #ffffff;
    color: #7c3aed;
    border: 1.5px solid #7c3aed;
    padding: 8px 16px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 750;
    cursor: pointer;
    transition: all 0.2s ease;
}
.btn-export:hover {
    background: #faf5ff;
    border-color: #6d28d9;
    color: #6d28d9;
}

/* Filter Card */
.filter-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    padding: 18px 22px;
    margin-bottom: 24px;
    box-shadow: 0 2px 12px rgba(6, 26, 58, 0.04);
}
.filter-form-grid {
    display: flex;
    align-items: flex-end;
    gap: 14px;
    flex-wrap: wrap;
}
.filter-field {
    display: flex;
    flex-direction: column;
    gap: 5px;
}
.filter-field label {
    font-size: 11.5px;
    font-weight: 750;
    color: #475569;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}
.filter-field select,
.filter-field input[type="date"] {
    height: 38px;
    padding: 0 12px;
    border-radius: 9px;
    border: 1px solid #cbd5e1;
    font-size: 13px;
    color: #0f172a;
    background: #f8fafc;
    min-width: 150px;
    outline: none;
    transition: border-color 0.2s;
}
.filter-field select:focus,
.filter-field input[type="date"]:focus {
    border-color: #7c3aed;
    background: #ffffff;
}

.btn-filter-apply {
    height: 38px;
    padding: 0 18px;
    border-radius: 9px;
    background: linear-gradient(135deg, #7c3aed, #6d28d9);
    color: #ffffff;
    border: none;
    font-size: 13px;
    font-weight: 750;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: opacity 0.2s;
}
.btn-filter-apply:hover {
    opacity: 0.92;
}

.btn-filter-reset {
    height: 38px;
    padding: 0 14px;
    border-radius: 9px;
    background: #f1f5f9;
    color: #64748b;
    border: 1px solid #e2e8f0;
    font-size: 13px;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    transition: all 0.2s;
}
.btn-filter-reset:hover {
    background: #e2e8f0;
    color: #334155;
}

/* KPI Cards */
.kpi-reports-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(210px, 1fr));
    gap: 16px;
    margin-bottom: 24px;
}
.kpi-reports-card {
    padding: 18px 20px;
    border-radius: 16px;
    background: #ffffff;
    border: 1px solid #e3eaf4;
    box-shadow: 0 4px 18px rgba(6, 26, 58, 0.04);
}
.kpi-reports-card.card-purple {
    border-left: 4px solid #7c3aed;
    background: linear-gradient(145deg, #ffffff 0%, #faf5ff 100%);
}
.kpi-reports-card.card-green {
    border-left: 4px solid #059669;
    background: linear-gradient(145deg, #ffffff 0%, #ecfdf5 100%);
}
.kpi-reports-card.card-blue {
    border-left: 4px solid #1677ff;
    background: linear-gradient(145deg, #ffffff 0%, #eff6ff 100%);
}
.kpi-reports-card.card-rose {
    border-left: 4px solid #e11d48;
    background: linear-gradient(145deg, #ffffff 0%, #fff1f2 100%);
}
.kpi-reports-card .card-label {
    font-size: 12.5px;
    font-weight: 750;
    color: #475569;
}
.kpi-reports-card .kpi-num {
    font-size: 27px;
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
.card-purple .kpi-sub { color: #6d28d9; background: #ede9fe; }
.card-green .kpi-sub { color: #065f46; background: #d1fae5; }
.card-blue .kpi-sub { color: #0369a1; background: #e0f2fe; }
.card-rose .kpi-sub { color: #be123c; background: #ffe4e6; }
.stage-color-pill {
    width: 12px;
    height: 12px;
    border-radius: 50%;
    display: inline-block;
}

/* Data Table Card */
.table-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 16px;
    padding: 20px 22px;
    box-shadow: 0 4px 18px rgba(6, 26, 58, 0.04);
}
.table-card-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 16px;
}
.table-card-header h3 {
    font-size: 16px;
    font-weight: 850;
    color: var(--navy);
    margin: 0;
}

.report-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    font-size: 13px;
}
.report-table th {
    background: #f8fafc;
    color: #475569;
    font-size: 11px;
    font-weight: 750;
    text-transform: uppercase;
    letter-spacing: 0.6px;
    padding: 12px 14px;
    border-bottom: 1px solid #e2e8f0;
    white-space: nowrap;
}
.report-table th:first-child {
    border-top-left-radius: 10px;
    border-bottom-left-radius: 10px;
}
.report-table th:last-child {
    border-top-right-radius: 10px;
    border-bottom-right-radius: 10px;
}
.report-table td {
    padding: 14px;
    border-bottom: 1px solid #f1f5f9;
    vertical-align: middle;
}
.report-table tr:hover td {
    background: #f8fafc;
}

.badge-pill {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 3px 8px;
    border-radius: 6px;
    font-size: 11px;
    font-weight: 750;
}

@media print {
    .sidebar, .top, .back-link-btn, .header-actions, .filter-card, .btn-action-view {
        display: none !important;
    }
    .main {
        margin-left: 0 !important;
        padding: 0 !important;
    }
    .content {
        padding: 0 !important;
    }
    .kpi-reports-card, .table-card {
        box-shadow: none !important;
        border: 1px solid #ccc !important;
    }
}
</style>

<div class="pipeline-status-page">
    <!-- Back to Hub & Header -->
    <a href="{{ route('platform-admin.reports.index') }}" class="back-link-btn">
        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
            <line x1="19" y1="12" x2="5" y2="12"></line>
            <polyline points="12 19 5 12 12 5"></polyline>
        </svg>
        <span>Back to All Reports</span>
    </a>

    <div class="report-page-header">
        <div>
            <div style="display:inline-flex; align-items:center; gap:6px; padding:3px 10px; border-radius:20px; background:#faf5ff; color:#7c3aed; font-size:11.5px; font-weight:750; border:1px solid #e9d5ff; margin-bottom:6px;">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="22 12 18 12 15 21 9 3 6 12 2 12"></polyline></svg>
                <span>Funnel Analytics</span>
            </div>
            <h1 class="title" style="font-size:24px; color:var(--navy);">Pipeline &amp; Status Funnel Report</h1>
            <div class="subtitle">
                Track progression, stage bottlenecks, and conversion drop-offs across sales stages.
            </div>
        </div>

        <div class="header-actions">
            <a href="{{ route('platform-admin.reports.export', request()->query()) }}" class="btn-export">
                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path>
                    <polyline points="7 10 12 15 17 10"></polyline>
                    <line x1="12" y1="15" x2="12" y2="3"></line>
                </svg>
                <span>Export CSV</span>
            </a>
        </div>
    </div>

    <!-- ======================================================================
         FILTERS CARD
         ====================================================================== -->
    <div class="filter-card">
        <form method="GET" action="{{ route('platform-admin.reports.pipeline-status') }}" id="reportFilterForm">
            <div class="filter-form-grid">
                <!-- Period Filter -->
                <div class="filter-field">
                    <label for="period">Time Period</label>
                    <select name="period" id="period" onchange="toggleCustomDates(this.value)">
                        <option value="all_time" {{ $period === 'all_time' ? 'selected' : '' }}>All Time</option>
                        <option value="today" {{ $period === 'today' ? 'selected' : '' }}>Today</option>
                        <option value="yesterday" {{ $period === 'yesterday' ? 'selected' : '' }}>Yesterday</option>
                        <option value="last_7_days" {{ $period === 'last_7_days' ? 'selected' : '' }}>Last 7 Days</option>
                        <option value="last_30_days" {{ $period === 'last_30_days' ? 'selected' : '' }}>Last 30 Days</option>
                        <option value="this_month" {{ $period === 'this_month' ? 'selected' : '' }}>This Month</option>
                        <option value="last_month" {{ $period === 'last_month' ? 'selected' : '' }}>Last Month</option>
                        <option value="this_year" {{ $period === 'this_year' ? 'selected' : '' }}>This Year</option>
                        <option value="custom" {{ $period === 'custom' ? 'selected' : '' }}>Custom Range</option>
                    </select>
                </div>

                <!-- Business / Tenant Filter -->
                <div class="filter-field">
                    <label for="business_id">Organization / Tenant</label>
                    <select name="business_id" id="business_id">
                        <option value="all">All Organizations</option>
                        @foreach($businesses as $b)
                            <option value="{{ $b->id }}" {{ (string)$businessId === (string)$b->id ? 'selected' : '' }}>
                                {{ $b->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Custom Date Range -->
                <div class="filter-field custom-date-group" style="{{ $period === 'custom' ? 'display:flex;' : 'display:none;' }}">
                    <label for="date_from">From Date</label>
                    <input type="date" name="date_from" id="date_from" value="{{ $dateFrom }}">
                </div>

                <div class="filter-field custom-date-group" style="{{ $period === 'custom' ? 'display:flex;' : 'display:none;' }}">
                    <label for="date_to">To Date</label>
                    <input type="date" name="date_to" id="date_to" value="{{ $dateTo }}">
                </div>

                <!-- Buttons -->
                <button type="submit" class="btn-filter-apply">
                    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/></svg>
                    <span>Apply Filters</span>
                </button>

                @if($period !== 'all_time' || ($businessId && $businessId !== 'all') || $dateFrom || $dateTo)
                    <a href="{{ route('platform-admin.reports.pipeline-status') }}" class="btn-filter-reset">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/></svg>
                        <span>Reset</span>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- ======================================================================
         KPI CARDS
         ====================================================================== -->
    <div class="kpi-reports-grid">
        <div class="kpi-reports-card card-purple">
            <div class="card-label">Total Funnel Volume</div>
            <div class="kpi-num">{{ number_format($totalLeads) }}</div>
            <div class="kpi-sub">{{ $statusData->count() }} {{ Str::plural('stage', $statusData->count()) }} with leads</div>
        </div>

        <div class="kpi-reports-card card-green">
            <div class="card-label">Converted / Won</div>
            <div class="kpi-num">{{ number_format($convertedLeads) }}</div>
            <div class="kpi-sub">{{ $overallConversionRate }}% Conversion Rate</div>
        </div>

        <div class="kpi-reports-card card-blue">
            <div class="card-label">Active In Funnel</div>
            <div class="kpi-num">{{ number_format($activeLeads) }}</div>
            <div class="kpi-sub">Work in Progress</div>
        </div>

        <div class="kpi-reports-card card-rose">
            <div class="card-label">Lost / Dropped</div>
            <div class="kpi-num">{{ number_format($lostLeads) }}</div>
            <div class="kpi-sub">{{ $totalLeads > 0 ? round(($lostLeads / $totalLeads) * 100, 1) : 0 }}% Lost Rate</div>
        </div>
    </div>

    <!-- ======================================================================
         DETAILED PIPELINE STAGE DATA TABLE
         ====================================================================== -->
    <div class="table-card">
        <div class="table-card-header">
            <div>
                <h3>Pipeline Stage Breakdown Table</h3>
                <div style="font-size:12.5px; color:#64748b; margin-top:3px;">
                    Stage-by-stage status inventory, conversion counts, and drop-off analysis.
                </div>
            </div>
        </div>

        <div style="overflow-x:auto;">
            <table class="report-table">
                <thead>
                    <tr>
                        <th>Pipeline Stage</th>
                        <th style="text-align:right;">Leads in Stage</th>
                        <th style="text-align:center; width:160px;">Funnel Share %</th>
                        <th style="text-align:right;">Won / Converted</th>
                        <th style="text-align:right;">Lost / Dropped</th>
                        <th style="text-align:center;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($statusData as $row)
                        <tr>
                            <td>
                                <div style="display:flex; align-items:center; gap:8px;">
                                    <span class="stage-color-pill" style="background: {{ $row->stage_color }};"></span>
                                    <span style="font-weight:800; color:var(--navy);">{{ $row->stage_name }}</span>
                                </div>
                            </td>
                            <td style="text-align:right; font-weight:800; font-size:14px; color:var(--navy);">
                                {{ number_format($row->stage_count) }}
                            </td>
                            <td style="text-align:center;">
                                <div style="font-weight:750; font-size:12px; margin-bottom:3px;">{{ $row->share_pct }}%</div>
                                <div style="width:100%; height:6px; background:#e2e8f0; border-radius:4px; overflow:hidden;">
                                    <div style="width:{{ max($row->share_pct, 4) }}%; height:100%; background:{{ $row->stage_color }};"></div>
                                </div>
                            </td>
                            <td style="text-align:right; font-weight:750; color:#059669;">
                                {{ number_format($row->converted_count) }}
                            </td>
                            <td style="text-align:right; font-weight:600; color:#e11d48;">
                                {{ number_format($row->lost_count) }}
                            </td>
                            <td style="text-align:center;">
                                <a href="{{ route('platform-admin.leads.index') }}?stage={{ urlencode($row->stage_name) }}" class="btn-action-view" style="font-size:11.5px; font-weight:750; color:#7c3aed; background:#faf5ff; border:1px solid #e9d5ff; padding:4px 10px; border-radius:7px; display:inline-flex; align-items:center; gap:4px;" title="View Leads in {{ $row->stage_name }}">
                                    <span>View Leads</span>
                                    <span>&rarr;</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" style="text-align:center; padding:32px; color:#94a3b8;">
                                No pipeline stages found.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
function toggleCustomDates(value) {
    const customFields = document.querySelectorAll('.custom-date-group');
    customFields.forEach(el => {
        el.style.display = value === 'custom' ? 'flex' : 'none';
    });
}
</script>
@endsection
