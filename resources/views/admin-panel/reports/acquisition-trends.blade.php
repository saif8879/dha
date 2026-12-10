@extends('admin-panel.layout')
@section('title', 'Lead Acquisition Trends Report')

@section('content')
<style>
/* Modern Glass & Reports Styles */
:root {
    --rep-blue: #1677ff;
    --rep-cyan: #0891b2;
    --rep-emerald: #059669;
    --rep-amber: #d97706;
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
    color: #d97706;
    border-color: #d97706;
    background: #fffbeb;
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
    color: #d97706;
    border: 1.5px solid #d97706;
    padding: 8px 16px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 750;
    cursor: pointer;
    transition: all 0.2s ease;
}
.btn-export:hover {
    background: #fffbeb;
    border-color: #b45309;
    color: #b45309;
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
    border-color: #d97706;
    background: #ffffff;
}

.btn-filter-apply {
    height: 38px;
    padding: 0 18px;
    border-radius: 9px;
    background: linear-gradient(135deg, #d97706, #b45309);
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
.kpi-reports-card.card-amber {
    border-left: 4px solid #d97706;
    background: linear-gradient(145deg, #ffffff 0%, #fffbeb 100%);
}
.kpi-reports-card.card-green {
    border-left: 4px solid #059669;
    background: linear-gradient(145deg, #ffffff 0%, #ecfdf5 100%);
}
.kpi-reports-card.card-blue {
    border-left: 4px solid #1677ff;
    background: linear-gradient(145deg, #ffffff 0%, #eff6ff 100%);
}
.kpi-reports-card.card-cyan {
    border-left: 4px solid #0891b2;
    background: linear-gradient(145deg, #ffffff 0%, #ecfeff 100%);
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
.card-amber .kpi-sub { color: #92400e; background: #fef3c7; }
.card-green .kpi-sub { color: #065f46; background: #d1fae5; }
.card-blue .kpi-sub { color: #0369a1; background: #e0f2fe; }
.card-cyan .kpi-sub { color: #0e7490; background: #cffafe; }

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
    .sidebar, .top, .back-link-btn, .header-actions, .filter-card {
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

@php
    $maxDayTotal = max($trendsData->max('total'), 1);
    $fourteenDayTotal = $trendsData->sum('total');
    $fourteenDayConverted = $trendsData->sum('converted');
    $dailyAvg = round($trendsData->avg('total'), 1);
@endphp

<div class="acquisition-trends-page">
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
            <div style="display:inline-flex; align-items:center; gap:6px; padding:3px 10px; border-radius:20px; background:#fffbeb; color:#d97706; font-size:11.5px; font-weight:750; border:1px solid #fde68a; margin-bottom:6px;">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="18" y1="20" x2="18" y2="10"></line><line x1="12" y1="20" x2="12" y2="4"></line><line x1="6" y1="20" x2="6" y2="14"></line></svg>
                <span>Acquisition Velocity</span>
            </div>
            <h1 class="title" style="font-size:24px; color:var(--navy);">Lead Acquisition Trends Report</h1>
            <div class="subtitle">
                14-day chronological intake velocity, daily incoming lead volume, and day-by-day conversion tracking.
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
        <form method="GET" action="{{ route('platform-admin.reports.acquisition-trends') }}" id="reportFilterForm">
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
                    <label for="business_id">Organization Focus</label>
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
                    <a href="{{ route('platform-admin.reports.acquisition-trends') }}" class="btn-filter-reset">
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
        <div class="kpi-reports-card card-amber">
            <div class="card-label">14-Day Acquisition Total</div>
            <div class="kpi-num">{{ number_format($fourteenDayTotal) }}</div>
            <div class="kpi-sub">Recent 14 calendar days</div>
        </div>

        <div class="kpi-reports-card card-green">
            <div class="card-label">14-Day Conversions</div>
            <div class="kpi-num">{{ number_format($fourteenDayConverted) }}</div>
            <div class="kpi-sub">{{ $fourteenDayTotal > 0 ? round(($fourteenDayConverted / $fourteenDayTotal) * 100, 1) : 0 }}% 14-Day Conv. Rate</div>
        </div>

        <div class="kpi-reports-card card-cyan">
            <div class="card-label">Daily Average Intake</div>
            <div class="kpi-num">{{ $dailyAvg }}</div>
            <div class="kpi-sub">Leads per day</div>
        </div>

        <div class="kpi-reports-card card-blue">
            <div class="card-label">Filtered Period Leads</div>
            <div class="kpi-num">{{ number_format($totalLeads) }}</div>
    </div>

    <!-- ======================================================================
         DETAILED DAILY TRENDS TABLE
         ====================================================================== -->
    <div class="table-card">
        <div class="table-card-header">
            <div>
                <h3>14-Day Daily Breakdown Table</h3>
                <div style="font-size:12.5px; color:#64748b; margin-top:3px;">
                    Exact daily volume metrics, conversion counts, and rate calculations.
                </div>
            </div>
        </div>

        <div style="overflow-x:auto;">
            <table class="report-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Day of Week</th>
                        <th style="text-align:right;">New Leads Intake</th>
                        <th style="text-align:right;">Converted</th>
                        <th style="text-align:right;">Daily Conv. Rate</th>
                        <th style="text-align:center; width:150px;">Intake Intensity</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($trendsData->reverse() as $row)
                        @php
                            $rate = $row['total'] > 0 ? round(($row['converted'] / $row['total']) * 100, 1) : 0;
                            $barWidth = $maxDayTotal > 0 ? max(round(($row['total'] / $maxDayTotal) * 100), 4) : 4;
                        @endphp
                        <tr>
                            <td style="font-weight:750; color:var(--navy);">
                                {{ \Carbon\Carbon::parse($row['date'])->format('d M, Y') }}
                            </td>
                            <td style="color:#64748b; font-weight:650;">
                                {{ $row['day_name'] }}
                            </td>
                            <td style="text-align:right; font-weight:800; font-size:14px; color:var(--navy);">
                                {{ $row['total'] }}
                            </td>
                            <td style="text-align:right; font-weight:750; color:#059669;">
                                {{ $row['converted'] }}
                            </td>
                            <td style="text-align:right;">
                                @if($row['total'] > 0 && $row['converted'] > 0)
                                    <span class="badge-pill" style="background:#ecfdf5; color:#059669; border:1px solid #a7f3d0;">
                                        {{ $rate }}%
                                    </span>
                                @elseif($row['total'] > 0)
                                    <span style="font-size:11px; color:#94a3b8;">0.0%</span>
                                @else
                                    <span style="color:#cbd5e1;">-</span>
                                @endif
                            </td>
                            <td style="text-align:center;">
                                <div style="width:100%; height:6px; background:#e2e8f0; border-radius:4px; overflow:hidden;">
                                    <div style="width:{{ $barWidth }}%; height:100%; background:#d97706;"></div>
                                </div>
                            </td>
                        </tr>
                    @endforeach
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
