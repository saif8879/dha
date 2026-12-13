@extends('admin-panel.layout')
@section('title', 'Organization & Tenant Reports')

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
    color: #1677ff;
    border-color: #1677ff;
    background: #eff6ff;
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
    color: #1677ff;
    border: 1.5px solid #1677ff;
    padding: 8px 16px;
    border-radius: 10px;
    font-size: 13px;
    font-weight: 750;
    cursor: pointer;
    transition: all 0.2s ease;
}
.btn-export:hover {
    background: #eff6ff;
    border-color: #1d4ed8;
    color: #1d4ed8;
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
    border-color: #1677ff;
    background: #ffffff;
}

.btn-filter-apply {
    height: 38px;
    padding: 0 18px;
    border-radius: 9px;
    background: linear-gradient(135deg, #1677ff, #1d4ed8);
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
.card-blue .kpi-sub { color: #0369a1; background: #e0f2fe; }
.card-green .kpi-sub { color: #065f46; background: #d1fae5; }
.card-cyan .kpi-sub { color: #0e7490; background: #cffafe; }
.card-amber .kpi-sub { color: #92400e; background: #fef3c7; }

.org-icon-box {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    background: #eff6ff;
    border: 1px solid #bfdbfe;
    color: #1677ff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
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

<div class="business-breakdown-page">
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
            <div style="display:inline-flex; align-items:center; gap:6px; padding:3px 10px; border-radius:20px; background:#eff6ff; color:#1677ff; font-size:11.5px; font-weight:750; border:1px solid #bfdbfe; margin-bottom:6px;">
                <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><rect x="4" y="2" width="16" height="20" rx="2"></rect><line x1="9" y1="22" x2="9" y2="18"></line><line x1="15" y1="22" x2="15" y2="18"></line></svg>
                <span>Multi-Tenant Analytics</span>
            </div>
            <h1 class="title" style="font-size:24px; color:var(--navy);">Organization &amp; Tenant Reports</h1>
            <div class="subtitle">
                Lead acquisition distribution, conversion rates, and volume comparisons across registered tenant businesses.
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
        <form method="GET" action="{{ route('platform-admin.reports.business-breakdown') }}" id="reportFilterForm">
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
                    <a href="{{ route('platform-admin.reports.business-breakdown') }}" class="btn-filter-reset">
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
        <div class="kpi-reports-card card-blue">
            <div class="card-label">Active Organizations</div>
            <div class="kpi-num">{{ $businessData->count() }}</div>
            <div class="kpi-sub">Total with leads recorded</div>
        </div>

        <div class="kpi-reports-card card-cyan">
            <div class="card-label">Total Leads Intake</div>
            <div class="kpi-num">{{ number_format($totalLeads) }}</div>
            <div class="kpi-sub">Combined tenant volume</div>
        </div>

        <div class="kpi-reports-card card-green">
            <div class="card-label">Tenant Conversions</div>
            <div class="kpi-num">{{ number_format($convertedLeads) }}</div>
            <div class="kpi-sub">{{ $overallConversionRate }}% Overall Conv. Rate</div>
        </div>

        <div class="kpi-reports-card card-amber">
            <div class="card-label">Active Lead Pipeline</div>
            <div class="kpi-num">{{ number_format($activeLeads) }}</div>
            <div class="kpi-sub">In negotiation</div>
        </div>
    </div>

    <!-- ======================================================================
         DETAILED TENANT PERFORMANCE TABLE
         ====================================================================== -->
    <div class="table-card">
        <div class="table-card-header">
            <div>
                <h3>Detailed Tenant Performance Breakdown</h3>
                <div style="font-size:12.5px; color:#64748b; margin-top:3px;">
                    Full tenant roster with intake share, conversions, active negotiations, and direct management links.
                </div>
            </div>
        </div>

        <div style="overflow-x:auto;">
            <table class="report-table">
                <thead>
                    <tr>
                        <th>Organization Name</th>
                        <th style="text-align:right;">Total Leads</th>
                        <th style="text-align:center; width:150px;">Share of Intake</th>
                        <th style="text-align:right;">Converted</th>
                        <th style="text-align:right;">Conv. Rate</th>
                        <th style="text-align:right;">Active</th>
                        <th style="text-align:right;">Lost</th>
                        <th style="text-align:center;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($businessData as $row)
                        <tr>
                            <td>
                                <div style="display:flex; align-items:center; gap:10px;">
                                    <div class="org-icon-box">
                                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                            <rect x="4" y="2" width="16" height="20" rx="2"></rect>
                                            <line x1="9" y1="22" x2="9" y2="18"></line>
                                            <line x1="15" y1="22" x2="15" y2="18"></line>
                                        </svg>
                                    </div>
                                    <div>
                                        <div style="font-weight:800; color:var(--navy);">{{ $row->business_name }}</div>
                                        <div style="font-size:11px; color:#64748b;">Public ID: <code>{{ $row->business_public_id ?? 'N/A' }}</code></div>
                                    </div>
                                </div>
                            </td>
                            <td style="text-align:right; font-weight:800; font-size:14px; color:var(--navy);">
                                {{ number_format($row->total_leads) }}
                            </td>
                            <td style="text-align:center;">
                                <div style="font-weight:750; font-size:12px; margin-bottom:3px;">{{ $row->share_pct }}%</div>
                                <div style="width:100%; height:6px; background:#e2e8f0; border-radius:4px; overflow:hidden;">
                                    <div style="width:{{ max($row->share_pct, 4) }}%; height:100%; background:#1677ff;"></div>
                                </div>
                            </td>
                            <td style="text-align:right; font-weight:750; color:#059669;">
                                {{ number_format($row->converted_leads) }}
                            </td>
                            <td style="text-align:right;">
                                <span class="badge-pill" style="background:#ecfdf5; color:#059669; border:1px solid #a7f3d0;">
                                    {{ $row->conversion_rate }}%
                                </span>
                            </td>
                            <td style="text-align:right; font-weight:700; color:#2563eb;">
                                {{ number_format($row->active_leads) }}
                            </td>
                            <td style="text-align:right; font-weight:600; color:#64748b;">
                                {{ number_format($row->lost_leads) }}
                            </td>
                            <td style="text-align:center;">
                                @if($row->business_id)
                                    <a href="{{ route('platform-admin.businesses.show', $row->business_public_id) }}" class="btn-action-view" style="font-size:11.5px; font-weight:750; color:#1677ff; background:#eff6ff; border:1px solid #bfdbfe; padding:4px 10px; border-radius:7px; display:inline-flex; align-items:center; gap:4px;" title="View Organization Details">
                                        <span>Manage</span>
                                        <span>&rarr;</span>
                                    </a>
                                @else
                                    <span style="color:#cbd5e1;">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" style="text-align:center; padding:32px; color:#94a3b8;">
                                No organization records found.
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
