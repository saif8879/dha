@extends('admin-panel.layout') 
@section('title','Tenant Governance') 
@section('content')
<h1 class="title">Tenant Governance & RBAC</h1>
<p class="subtitle">Live business, branch, membership, invitation and role state.</p>

<style>
.kpi-gov-card {
    position: relative;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    text-decoration: none;
    cursor: pointer;
    background: linear-gradient(145deg, #ffffff 0%, #f4f8fe 100%) !important;
    border: 1px solid #d4e5fb !important;
    box-shadow: 0 4px 14px rgba(22, 119, 255, 0.08), 0 1px 3px rgba(6, 26, 58, 0.04) !important;
    transition: all 0.28s cubic-bezier(0.4, 0, 0.2, 1) !important;
}
.kpi-gov-card.business-card {
    border-left: 4px solid var(--blue) !important;
}
.kpi-gov-card.business-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 14px 28px rgba(22, 119, 255, 0.16), 0 4px 10px rgba(22, 119, 255, 0.08) !important;
    border-color: var(--blue) !important;
}
.kpi-gov-card.branch-card {
    border-left: 4px solid #0284c7 !important;
    background: linear-gradient(145deg, #ffffff 0%, #f0f9ff 100%) !important;
    box-shadow: 0 4px 14px rgba(2, 132, 199, 0.08), 0 1px 3px rgba(6, 26, 58, 0.04) !important;
}
.kpi-gov-card.branch-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 14px 28px rgba(2, 132, 199, 0.16), 0 4px 10px rgba(2, 132, 199, 0.08) !important;
    border-color: #0284c7 !important;
}
.kpi-gov-card .card-head {
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.kpi-gov-card .card-label {
    font-size: 13px;
    font-weight: 700;
    color: var(--navy);
    letter-spacing: 0.2px;
}
.kpi-gov-card .icon-box {
    width: 36px;
    height: 36px;
    border-radius: 9px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    transition: all 0.25s ease;
}
.kpi-gov-card.business-card .icon-box {
    background: #e7f1ff;
    color: var(--blue);
}
.kpi-gov-card.business-card:hover .icon-box {
    background: var(--blue);
    color: #ffffff;
    transform: scale(1.08) rotate(-4deg);
    box-shadow: 0 4px 12px rgba(22, 119, 255, 0.35);
}
.kpi-gov-card.branch-card .icon-box {
    background: #e0f2fe;
    color: #0284c7;
}
.kpi-gov-card.branch-card:hover .icon-box {
    background: #0284c7;
    color: #ffffff;
    transform: scale(1.08) rotate(4deg);
    box-shadow: 0 4px 12px rgba(2, 132, 199, 0.35);
}
.kpi-gov-card .kpi-val {
    font-size: 28px;
    font-weight: 800;
    color: var(--navy);
    margin: 8px 0 6px;
    line-height: 1.1;
    transition: color 0.2s ease;
}
.kpi-gov-card.business-card:hover .kpi-val {
    color: var(--blue);
}
.kpi-gov-card.branch-card:hover .kpi-val {
    color: #0284c7;
}
.kpi-gov-card .kpi-sub {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 11px;
    font-weight: 600;
    padding: 2px 9px;
    border-radius: 12px;
    width: fit-content;
}
.kpi-gov-card.business-card .kpi-sub {
    color: #07734d;
    background: #ecfdf5;
    border: 1px solid #bbf7d0;
}
.kpi-gov-card.branch-card .kpi-sub {
    color: #0369a1;
    background: #e0f2fe;
    border: 1px solid #bae6fd;
}
.kpi-gov-card.membership-card {
    border-left: 4px solid #6366f1 !important;
    background: linear-gradient(145deg, #ffffff 0%, #f5f3ff 100%) !important;
    box-shadow: 0 4px 14px rgba(99, 102, 241, 0.08), 0 1px 3px rgba(6, 26, 58, 0.04) !important;
}
.kpi-gov-card.membership-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 14px 28px rgba(99, 102, 241, 0.18), 0 4px 10px rgba(99, 102, 241, 0.08) !important;
    border-color: #6366f1 !important;
}
.kpi-gov-card.membership-card .icon-box {
    background: #eef2ff;
    color: #6366f1;
}
.kpi-gov-card.membership-card:hover .icon-box {
    background: #6366f1;
    color: #ffffff;
    transform: scale(1.08) rotate(-4deg);
    box-shadow: 0 4px 12px rgba(99, 102, 241, 0.35);
}
.kpi-gov-card.membership-card:hover .kpi-val {
    color: #6366f1;
}
.kpi-gov-card.membership-card .kpi-sub {
    color: #4338ca;
    background: #eef2ff;
    border: 1px solid #c7d2fe;
}
.kpi-gov-card.membership-card .pulse-indicator {
    background-color: #6366f1;
    box-shadow: 0 0 0 0 rgba(99, 102, 241, 0.7);
}

.kpi-gov-card.invitation-card {
    border-left: 4px solid #f59e0b !important;
    background: linear-gradient(145deg, #ffffff 0%, #fffbeb 100%) !important;
    box-shadow: 0 4px 14px rgba(245, 158, 11, 0.08), 0 1px 3px rgba(6, 26, 58, 0.04) !important;
}
.kpi-gov-card.invitation-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 14px 28px rgba(245, 158, 11, 0.18), 0 4px 10px rgba(245, 158, 11, 0.08) !important;
    border-color: #f59e0b !important;
}
.kpi-gov-card.invitation-card .icon-box {
    background: #fef3c7;
    color: #f59e0b;
}
.kpi-gov-card.invitation-card:hover .icon-box {
    background: #f59e0b;
    color: #ffffff;
    transform: scale(1.08) rotate(4deg);
    box-shadow: 0 4px 12px rgba(245, 158, 11, 0.35);
}
.kpi-gov-card.invitation-card:hover .kpi-val {
    color: #f59e0b;
}
.kpi-gov-card.invitation-card .kpi-sub {
    color: #92400e;
    background: #fef3c7;
    border: 1px solid #fde68a;
}
.kpi-gov-card.invitation-card .pulse-indicator {
    background-color: #f59e0b;
    box-shadow: 0 0 0 0 rgba(245, 158, 11, 0.7);
}

.kpi-gov-card.role-card {
    border-left: 4px solid #e11d48 !important;
    background: linear-gradient(145deg, #ffffff 0%, #fff1f2 100%) !important;
    box-shadow: 0 4px 14px rgba(225, 29, 72, 0.08), 0 1px 3px rgba(6, 26, 58, 0.04) !important;
}
.kpi-gov-card.role-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 14px 28px rgba(225, 29, 72, 0.18), 0 4px 10px rgba(225, 29, 72, 0.08) !important;
    border-color: #e11d48 !important;
}
.kpi-gov-card.role-card .icon-box {
    background: #ffe4e6;
    color: #e11d48;
}
.kpi-gov-card.role-card:hover .icon-box {
    background: #e11d48;
    color: #ffffff;
    transform: scale(1.08) rotate(-4deg);
    box-shadow: 0 4px 12px rgba(225, 29, 72, 0.35);
}
.kpi-gov-card.role-card:hover .kpi-val {
    color: #e11d48;
}
.kpi-gov-card.role-card .kpi-sub {
    color: #9f1239;
    background: #ffe4e6;
    border: 1px solid #fecdd3;
}
.kpi-gov-card.role-card .pulse-indicator {
    background-color: #e11d48;
    box-shadow: 0 0 0 0 rgba(225, 29, 72, 0.7);
}

.pulse-indicator {
    width: 6px;
    height: 6px;
    border-radius: 50%;
    animation: pulse-dot-gov 2s infinite cubic-bezier(0.45, 0, 0.55, 1);
}
@keyframes pulse-dot-gov {
    0% { transform: scale(0.95); box-shadow: 0 0 0 0 currentColor; }
    70% { transform: scale(1.05); box-shadow: 0 0 0 5px transparent; }
    100% { transform: scale(0.95); box-shadow: 0 0 0 0 transparent; }
}

.table-inv-row {
    transition: background 0.2s ease;
}
.table-inv-row:hover td {
    background: #fdfdfd;
}
.avatar-mini {
    width: 30px;
    height: 30px;
    border-radius: 8px;
    background: linear-gradient(135deg, #f59e0b, #d97706);
    color: #fff;
    font-weight: 800;
    font-size: 12px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    flex-shrink: 0;
}
</style>

<!-- Clickable KPI Governance Cards -->
<div class="grid kpis" style="grid-template-columns: repeat(auto-fit, minmax(215px, 1fr)); margin: 20px 0;">
    <!-- Businesses -->
    <a href="{{ route('platform-admin.businesses.index') }}" class="card kpi kpi-gov-card business-card" title="Click to view all tenant businesses in detail table view">
        <div class="card-head">
            <span class="card-label">Businesses</span>
            <div class="icon-box">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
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
        </div>
        <div class="kpi-val">{{ number_format($metrics['businesses']) }}</div>
        <div class="kpi-sub">
            <span class="pulse-indicator"></span>
            <span>{{ number_format($metrics['active_businesses'] ?? $metrics['businesses']) }} Active</span>
        </div>
    </a>

    <!-- Branches -->
    <a href="{{ route('platform-admin.branches.index') }}" class="card kpi kpi-gov-card branch-card" title="Click to view all branch locations in detail table view">
        <div class="card-head">
            <span class="card-label">Branches</span>
            <div class="icon-box">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="6" y1="3" x2="6" y2="15"></line>
                    <circle cx="18" cy="6" r="3"></circle>
                    <circle cx="6" cy="18" r="3"></circle>
                    <path d="M18 9a9 9 0 0 1-9 9"></path>
                </svg>
            </div>
        </div>
        <div class="kpi-val">{{ number_format($metrics['branches']) }}</div>
        <div class="kpi-sub">
            <span class="pulse-indicator"></span>
            <span>{{ number_format($metrics['active_branches'] ?? $metrics['branches']) }} Active</span>
        </div>
    </a>

    <!-- Memberships -->
    <a href="{{ route('platform-admin.memberships.index') }}" class="card kpi kpi-gov-card membership-card" title="Click to view all staff memberships in detail table view">
        <div class="card-head">
            <span class="card-label">Memberships</span>
            <div class="icon-box">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                    <circle cx="9" cy="7" r="4"></circle>
                    <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                    <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                </svg>
            </div>
        </div>
        <div class="kpi-val">{{ number_format($metrics['memberships']) }}</div>
        <div class="kpi-sub">
            <span class="pulse-indicator"></span>
            <span>{{ number_format($metrics['active_memberships'] ?? $metrics['memberships']) }} Active Staff</span>
        </div>
    </a>

    <!-- Pending Invitations -->
    <a href="{{ route('platform-admin.invitations.index') }}" class="card kpi kpi-gov-card invitation-card" title="Click to view all invitations in detail table view">
        <div class="card-head">
            <span class="card-label">Pending Invitations</span>
            <div class="icon-box">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <rect width="20" height="16" x="2" y="4" rx="2"></rect>
                    <path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path>
                </svg>
            </div>
        </div>
        <div class="kpi-val">{{ number_format($metrics['pending_invitations']) }}</div>
        <div class="kpi-sub">
            <span class="pulse-indicator"></span>
            <span>{{ number_format($metrics['total_invitations'] ?? $metrics['pending_invitations']) }} Total Sent</span>
        </div>
    </a>

    <!-- Custom Roles -->
    <a href="{{ route('platform-admin.roles.index') }}" class="card kpi kpi-gov-card role-card" title="Click to view and manage roles & permissions in detail table view">
        <div class="card-head">
            <span class="card-label">Custom Roles</span>
            <div class="icon-box">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                </svg>
            </div>
        </div>
        <div class="kpi-val">{{ number_format($metrics['custom_roles']) }}</div>
        <div class="kpi-sub">
            <span class="pulse-indicator"></span>
            <span>{{ number_format($metrics['system_roles'] ?? 0) }} System Roles</span>
        </div>
    </a>
</div>

<!-- Invitation Lifecycle Section -->
<div class="card" style="margin-top:20px;">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:14px; flex-wrap:wrap; gap:10px;">
        <div style="display:flex; align-items:center; gap:10px;">
            <div style="width:34px; height:34px; border-radius:9px; background:#fef3c7; color:#d97706; display:flex; align-items:center; justify-content:center;">
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="20" height="16" x="2" y="4" rx="2"></rect><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path></svg>
            </div>
            <div>
                <h3 style="margin:0; font-size:16px; font-weight:800; color:var(--navy);">Invitation Lifecycle</h3>
                <div style="font-size:11px; color:var(--muted); font-weight:500;">Recent employee invitations and onboarding status</div>
            </div>
        </div>
        <a href="{{ route('platform-admin.invitations.index') }}" class="btn secondary" style="font-size:12px; font-weight:700; display:inline-flex; align-items:center; gap:6px;">
            View All Invitations &rarr;
        </a>
    </div>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Business</th>
                    <th>Invitee</th>
                    <th>Role</th>
                    <th>Status</th>
                    <th>Expires</th>
                    <th style="text-align:right;">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($invitations as $i)
                @php
                    $isExpired = empty($i->accepted_at) && !empty($i->expires_at) && now()->greaterThan($i->expires_at);
                    $isAccepted = !empty($i->accepted_at);
                    $computedStatus = $isAccepted ? 'accepted' : ($isExpired ? 'expired' : $i->status);
                @endphp
                <tr class="table-inv-row">
                    <td>
                        @if(!empty($i->business_public_id))
                        <a href="{{ route('platform-admin.businesses.show', $i->business_public_id) }}" style="font-weight:750; color:var(--blue); text-decoration:none;">
                            {{ $i->business }}
                        </a>
                        @else
                        <b>{{ $i->business }}</b>
                        @endif
                    </td>
                    <td>
                        <div style="display:flex; align-items:center; gap:8px;">
                            <div class="avatar-mini">
                                {{ strtoupper(substr($i->name ?? ($i->email ?? 'I'), 0, 1)) }}
                            </div>
                            <div style="display:flex; flex-direction:column;">
                                <span style="font-weight:750; color:var(--navy);">{{ $i->name ?? 'Invitee' }}</span>
                                <small style="color:var(--muted);">{{ $i->email }}</small>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span style="display:inline-flex; align-items:center; gap:4px; font-size:11px; font-weight:700; color:#3730a3; background:#eef2ff; padding:2px 8px; border-radius:6px; border:1px solid #c7d2fe;">
                            {{ $i->role ?? 'Staff' }}
                        </span>
                    </td>
                    <td>
                        <span class="badge {{ $computedStatus === 'accepted' ? 'active' : ($computedStatus === 'pending' ? '' : 'failed') }}">
                            {{ $computedStatus }}
                        </span>
                    </td>
                    <td>
                        @if(!empty($i->expires_at))
                        <span style="font-size:12px; color:{{ $isExpired ? '#dc2626' : 'inherit' }}; font-weight:{{ $isExpired ? '700' : 'normal' }};">
                            {{ \Carbon\Carbon::parse($i->expires_at)->format('d M Y') }}
                        </span>
                        @else
                        <span style="font-size:11px; color:var(--muted);">N/A</span>
                        @endif
                    </td>
                    <td style="text-align:right;">
                        <a href="{{ route('platform-admin.invitations.show', $i->public_id ?? $i->id) }}" class="action-icon-btn" title="View Invitation Details">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="text-align:center; padding:30px; color:var(--muted);">
                        No invitation activity recorded yet.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection