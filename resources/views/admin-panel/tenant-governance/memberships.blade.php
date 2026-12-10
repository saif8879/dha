@extends('admin-panel.layout')
@section('title', 'Tenant Memberships')

@section('content')
<style>
.memberships-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    flex-wrap: wrap;
    gap: 16px;
    margin-bottom: 20px;
}
.kpi-member-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 20px;
}
@media (max-width: 768px) {
    .kpi-member-grid {
        grid-template-columns: 1fr;
    }
}
.kpi-member-card {
    background: #ffffff;
    border: 1px solid var(--line);
    border-radius: 14px;
    padding: 16px 18px;
    box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
    transition: all 0.25s ease;
}
.kpi-member-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 24px rgba(15, 23, 42, 0.08);
}
.kpi-member-card .card-title {
    font-size: 11px;
    font-weight: 700;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 6px;
}
.kpi-member-card .card-val {
    font-size: 24px;
    font-weight: 850;
    color: var(--navy);
}
.staff-avatar {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
    color: #ffffff;
    font-weight: 800;
    font-size: 14px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 2px 8px rgba(99, 102, 241, 0.25);
    flex-shrink: 0;
}
.status-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 3px 9px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
    text-transform: capitalize;
}
.status-pill.status-active {
    background: #ecfdf5;
    color: #047857;
    border: 1px solid #a7f3d0;
}
.status-pill.status-inactive,
.status-pill.status-suspended {
    background: #fef2f2;
    color: #b91c1c;
    border: 1px solid #fecaca;
}
.status-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
}
.status-active .status-dot {
    background-color: #10b981;
    box-shadow: 0 0 6px rgba(16, 185, 129, 0.6);
}
.status-inactive .status-dot,
.status-suspended .status-dot {
    background-color: #ef4444;
}
.action-icon-btn {
    width: 30px;
    height: 30px;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: #f1f5f9;
    color: #475569;
    border: 1px solid #e2e8f0;
    transition: all 0.2s ease;
    text-decoration: none;
}
.action-icon-btn:hover {
    background: var(--blue);
    color: #ffffff;
    border-color: var(--blue);
    transform: translateY(-2px);
    box-shadow: 0 4px 10px rgba(22, 119, 255, 0.28);
}
.branch-tag {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    font-size: 10px;
    font-weight: 700;
    padding: 2px 7px;
    border-radius: 6px;
    background: #e0f2fe;
    color: #0369a1;
    border: 1px solid #bae6fd;
}
.primary-tag {
    font-size: 9px;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.4px;
    background: #fef3c7;
    color: #b45309;
    border: 1px solid #fde68a;
    padding: 1px 5px;
    border-radius: 4px;
}
</style>

<div class="memberships-header">
    <div>
        <div style="display:flex; align-items:center; gap:8px; margin-bottom:8px;">
            <a href="{{ route('platform-admin.tenant-governance.index') }}" class="btn secondary" style="padding:6px 12px; font-size:12px; display:inline-flex; align-items:center; gap:6px;">
                &larr; Back to Tenant Governance
            </a>
            <span style="color:var(--muted); font-size:13px;">/</span>
            <span style="font-size:13px; font-weight:700; color:var(--navy);">Memberships</span>
        </div>
        <h1 class="title" style="margin:0;">Tenant Memberships & Staff</h1>
        <div class="subtitle">All tenant staff associations, roles, and branch assignments across all businesses.</div>
    </div>
</div>

<!-- KPI Summary Cards -->
<div class="kpi-member-grid">
    <div class="kpi-member-card" style="border-left: 4px solid #6366f1;">
        <div class="card-title">Total Memberships</div>
        <div class="card-val">{{ number_format($counts['total']) }}</div>
        <div style="font-size:11px; color:var(--muted); margin-top:4px;">Across all registered tenant businesses</div>
    </div>
    <div class="kpi-member-card" style="border-left: 4px solid #10b981;">
        <div class="card-title">Active Staff Members</div>
        <div class="card-val" style="color:#059669;">{{ number_format($counts['active']) }}</div>
        <div style="font-size:11px; color:var(--muted); margin-top:4px;">Currently active employment status</div>
    </div>
    <div class="kpi-member-card" style="border-left: 4px solid #f59e0b;">
        <div class="card-title">Inactive / Suspended</div>
        <div class="card-val" style="color:#d97706;">{{ number_format($counts['inactive']) }}</div>
        <div style="font-size:11px; color:var(--muted); margin-top:4px;">Disabled or pending reactivation</div>
    </div>
</div>

<!-- Filter Bar -->
<div class="card" style="margin-bottom:16px; padding:14px 18px;">
    <form method="GET" action="{{ route('platform-admin.memberships.index') }}" style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
        <input 
            type="text" 
            name="q" 
            value="{{ $q }}" 
            placeholder="Search by staff name, email, mobile, business, role..." 
            class="input" 
            style="flex:1; min-width:240px;"
        >
        <select name="status" class="input" style="min-width:140px;">
            <option value="all" {{ $status === 'all' || $status === '' ? 'selected' : '' }}>All Statuses</option>
            <option value="active" {{ $status === 'active' ? 'selected' : '' }}>Active Only</option>
            <option value="inactive" {{ $status === 'inactive' ? 'selected' : '' }}>Inactive Only</option>
            <option value="suspended" {{ $status === 'suspended' ? 'selected' : '' }}>Suspended Only</option>
        </select>
        <button type="submit" class="btn">Filter</button>
        @if($q !== '' || ($status !== '' && $status !== 'all') || $businessId !== '')
        <a href="{{ route('platform-admin.memberships.index') }}" class="btn secondary">Reset</a>
        @endif
    </form>
</div>

<!-- Memberships Table -->
<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Staff Member</th>
                    <th>Tenant Business</th>
                    <th>Role & RBAC</th>
                    <th>Assigned Branches</th>
                    <th>Status</th>
                    <th>Joined</th>
                    <th style="text-align:right;">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($memberships as $m)
                @php
                    $initial = strtoupper(substr($m->user_name ?? 'U', 0, 1));
                    $statusClass = match(strtolower($m->employment_status ?? '')) {
                        'active' => 'status-active',
                        'suspended', 'inactive', 'terminated' => 'status-inactive',
                        default => 'status-active'
                    };
                @endphp
                <tr>
                    <td>
                        <div style="display:flex; align-items:center; gap:10px;">
                            <div class="staff-avatar">
                                {{ $initial }}
                            </div>
                            <div style="display:flex; flex-direction:column;">
                                <div style="display:flex; align-items:center; gap:6px;">
                                    <a href="{{ route('platform-admin.users.show', $m->user_public_id ?? $m->user_id) }}" style="font-weight:800; color:var(--navy); text-decoration:none;">
                                        {{ $m->user_name }}
                                    </a>
                                    @if($m->is_primary)
                                    <span class="primary-tag" title="Primary business owner/member">Primary</span>
                                    @endif
                                </div>
                                <span style="font-size:11px; color:#64748b;">{{ $m->user_email }}</span>
                                @if(!empty($m->user_mobile))
                                <span style="font-size:10px; color:#94a3b8;">{{ $m->user_mobile }}</span>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td>
                        <div style="display:flex; flex-direction:column;">
                            <a href="{{ route('platform-admin.businesses.show', $m->business_public_id) }}" style="font-weight:750; color:var(--blue); text-decoration:none;">
                                {{ $m->business_name }}
                            </a>
                            <span style="font-size:10px; color:#94a3b8; font-family:monospace;">
                                #{{ substr($m->business_public_id, 0, 10) }}
                            </span>
                        </div>
                    </td>
                    <td>
                        <span style="display:inline-flex; align-items:center; gap:5px; font-size:11px; font-weight:750; color:#3730a3; background:#eef2ff; padding:3px 9px; border-radius:10px; border:1px solid #c7d2fe;">
                            <svg width="11" height="11" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path></svg>
                            {{ $m->role_name ?? 'Staff Member' }}
                        </span>
                    </td>
                    <td>
                        @if(!empty($m->branch_names))
                            <div style="display:flex; flex-wrap:wrap; gap:4px; max-width:220px;">
                                @foreach(array_slice($m->branch_names, 0, 2) as $bName)
                                <span class="branch-tag">{{ $bName }}</span>
                                @endforeach
                                @if(count($m->branch_names) > 2)
                                <span class="branch-tag">+{{ count($m->branch_names) - 2 }} more</span>
                                @endif
                            </div>
                        @else
                            <span style="font-size:11px; color:#94a3b8; font-style:italic;">All / Unassigned</span>
                        @endif
                    </td>
                    <td>
                        <span class="status-pill {{ $statusClass }}">
                            <span class="status-dot"></span>
                            {{ $m->employment_status }}
                        </span>
                    </td>
                    <td>
                        <div style="display:flex; flex-direction:column;">
                            <span style="font-size:11px; font-weight:600; color:#334155;">
                                {{ !empty($m->joined_at) ? \Carbon\Carbon::parse($m->joined_at)->format('d M Y') : (\Carbon\Carbon::parse($m->created_at)->format('d M Y')) }}
                            </span>
                            <span style="font-size:10px; color:#94a3b8;">
                                {{ !empty($m->joined_at) ? \Carbon\Carbon::parse($m->joined_at)->diffForHumans() : \Carbon\Carbon::parse($m->created_at)->diffForHumans() }}
                            </span>
                        </div>
                    </td>
                    <td style="text-align:right;">
                        <a href="{{ route('platform-admin.memberships.show', $m->id) }}" class="action-icon-btn" title="View Membership Details">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="7" style="text-align:center; padding:40px 16px;">
                        <div style="display:flex; flex-direction:column; align-items:center; justify-content:center; gap:8px; color:var(--muted);">
                            <div style="width:42px; height:42px; border-radius:12px; background:#eef2ff; color:#6366f1; display:flex; align-items:center; justify-content:center;">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                            </div>
                            <span style="font-size:13px; font-weight:700; color:#1e293b;">No tenant memberships found.</span>
                            <span style="font-size:12px; color:var(--muted);">Try clearing your search query or adjusting the status filter.</span>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($memberships->hasPages())
    <div style="padding:14px 18px; border-top:1px solid var(--line);">
        {{ $memberships->links() }}
    </div>
    @endif
</div>
@endsection
