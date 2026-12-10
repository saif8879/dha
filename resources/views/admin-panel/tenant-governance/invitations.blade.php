@extends('admin-panel.layout')
@section('title', 'Employee Invitations')

@section('content')
<style>
.invitations-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    flex-wrap: wrap;
    gap: 16px;
    margin-bottom: 20px;
}
.kpi-inv-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 20px;
}
@media (max-width: 900px) {
    .kpi-inv-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}
@media (max-width: 520px) {
    .kpi-inv-grid {
        grid-template-columns: 1fr;
    }
}
.kpi-inv-card {
    background: #ffffff;
    border: 1px solid var(--line);
    border-radius: 14px;
    padding: 16px 18px;
    box-shadow: 0 4px 14px rgba(15, 23, 42, 0.04);
    transition: all 0.25s ease;
}
.kpi-inv-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 10px 24px rgba(15, 23, 42, 0.08);
}
.kpi-inv-card .card-title {
    font-size: 11px;
    font-weight: 700;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 6px;
}
.kpi-inv-card .card-val {
    font-size: 24px;
    font-weight: 850;
    color: var(--navy);
}
.invitee-avatar {
    width: 36px;
    height: 36px;
    border-radius: 10px;
    background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
    color: #ffffff;
    font-weight: 800;
    font-size: 14px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 2px 8px rgba(245, 158, 11, 0.25);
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
.status-pill.status-accepted {
    background: #ecfdf5;
    color: #047857;
    border: 1px solid #a7f3d0;
}
.status-pill.status-pending {
    background: #fffbeb;
    color: #b45309;
    border: 1px solid #fde68a;
}
.status-pill.status-expired,
.status-pill.status-failed {
    background: #fef2f2;
    color: #b91c1c;
    border: 1px solid #fecaca;
}
.status-dot {
    width: 6px;
    height: 6px;
    border-radius: 50%;
}
.status-accepted .status-dot {
    background-color: #10b981;
    box-shadow: 0 0 6px rgba(16, 185, 129, 0.6);
}
.status-pending .status-dot {
    background-color: #f59e0b;
    box-shadow: 0 0 6px rgba(245, 158, 11, 0.6);
    animation: statusPulseAmber 2s infinite;
}
.status-expired .status-dot,
.status-failed .status-dot {
    background-color: #ef4444;
}
@keyframes statusPulseAmber {
    0%, 100% { transform: scale(0.95); opacity: 0.8; }
    50% { transform: scale(1.2); opacity: 1; }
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
</style>

<div class="invitations-header">
    <div>
        <div style="display:flex; align-items:center; gap:8px; margin-bottom:8px;">
            <a href="{{ route('platform-admin.tenant-governance.index') }}" class="btn secondary" style="padding:6px 12px; font-size:12px; display:inline-flex; align-items:center; gap:6px;">
                &larr; Back to Tenant Governance
            </a>
            <span style="color:var(--muted); font-size:13px;">/</span>
            <span style="font-size:13px; font-weight:700; color:var(--navy);">Staff Invitations</span>
        </div>
        <h1 class="title" style="margin:0;">Employee & Staff Invitations</h1>
        <div class="subtitle">Complete audit of tenant invitation lifecycles, token delivery, and onboarding progress.</div>
    </div>
</div>

<!-- KPI Summary Grid -->
<div class="kpi-inv-grid">
    <div class="kpi-inv-card" style="border-left: 4px solid #3b82f6;">
        <div class="card-title">Total Sent</div>
        <div class="card-val">{{ number_format($counts['total']) }}</div>
        <div style="font-size:11px; color:var(--muted); margin-top:4px;">All dispatched invitations</div>
    </div>
    <div class="kpi-inv-card" style="border-left: 4px solid #f59e0b;">
        <div class="card-title">Pending Acceptance</div>
        <div class="card-val" style="color:#d97706;">{{ number_format($counts['pending']) }}</div>
        <div style="font-size:11px; color:var(--muted); margin-top:4px;">Awaiting staff response</div>
    </div>
    <div class="kpi-inv-card" style="border-left: 4px solid #10b981;">
        <div class="card-title">Successfully Accepted</div>
        <div class="card-val" style="color:#059669;">{{ number_format($counts['accepted']) }}</div>
        <div style="font-size:11px; color:var(--muted); margin-top:4px;">Converted to active staff</div>
    </div>
    <div class="kpi-inv-card" style="border-left: 4px solid #ef4444;">
        <div class="card-title">Expired Tokens</div>
        <div class="card-val" style="color:#dc2626;">{{ number_format($counts['expired']) }}</div>
        <div style="font-size:11px; color:var(--muted); margin-top:4px;">Past expiry timestamp</div>
    </div>
</div>

<!-- Filter Bar -->
<div class="card" style="margin-bottom:16px; padding:14px 18px;">
    <form method="GET" action="{{ route('platform-admin.invitations.index') }}" style="display:flex; gap:10px; flex-wrap:wrap; align-items:center;">
        <input 
            type="text" 
            name="q" 
            value="{{ $q }}" 
            placeholder="Search by invitee name, email, mobile, business, role..." 
            class="input" 
            style="flex:1; min-width:240px;"
        >
        <select name="status" class="input" style="min-width:140px;">
            <option value="all" {{ $status === 'all' || $status === '' ? 'selected' : '' }}>All Statuses</option>
            <option value="pending" {{ $status === 'pending' ? 'selected' : '' }}>Pending</option>
            <option value="accepted" {{ $status === 'accepted' ? 'selected' : '' }}>Accepted</option>
            <option value="expired" {{ $status === 'expired' ? 'selected' : '' }}>Expired</option>
            <option value="failed" {{ $status === 'failed' ? 'selected' : '' }}>Failed</option>
        </select>
        <button type="submit" class="btn">Filter</button>
        @if($q !== '' || ($status !== '' && $status !== 'all') || $businessId !== '')
        <a href="{{ route('platform-admin.invitations.index') }}" class="btn secondary">Reset</a>
        @endif
    </form>
</div>

<!-- Invitations Table -->
<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Invitee</th>
                    <th>Tenant Business</th>
                    <th>Role & Designation</th>
                    <th>Assigned Branches</th>
                    <th>Invited By</th>
                    <th>Status</th>
                    <th>Lifecycle</th>
                    <th style="text-align:right;">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($invitations as $i)
                @php
                    $initial = strtoupper(substr($i->name ?? ($i->email ?? 'I'), 0, 1));
                    $isExpired = empty($i->accepted_at) && !empty($i->expires_at) && now()->greaterThan($i->expires_at);
                    $isAccepted = !empty($i->accepted_at);
                    $computedStatus = $isAccepted ? 'accepted' : ($isExpired ? 'expired' : $i->status);
                    $statusClass = match(strtolower($computedStatus)) {
                        'accepted' => 'status-accepted',
                        'pending' => 'status-pending',
                        'expired', 'failed' => 'status-expired',
                        default => 'status-pending'
                    };
                @endphp
                <tr>
                    <td>
                        <div style="display:flex; align-items:center; gap:10px;">
                            <div class="invitee-avatar">
                                {{ $initial }}
                            </div>
                            <div style="display:flex; flex-direction:column;">
                                <span style="font-weight:800; color:var(--navy);">
                                    {{ $i->name ?? 'Invited Colleague' }}
                                </span>
                                <span style="font-size:11px; color:#64748b;">{{ $i->email }}</span>
                                @if(!empty($i->mobile))
                                <span style="font-size:10px; color:#94a3b8;">{{ $i->mobile }}</span>
                                @endif
                            </div>
                        </div>
                    </td>
                    <td>
                        <div style="display:flex; flex-direction:column;">
                            <a href="{{ route('platform-admin.businesses.show', $i->business_public_id) }}" style="font-weight:750; color:var(--blue); text-decoration:none;">
                                {{ $i->business_name }}
                            </a>
                            <span style="font-size:10px; color:#94a3b8; font-family:monospace;">
                                #{{ substr($i->business_public_id, 0, 10) }}
                            </span>
                        </div>
                    </td>
                    <td>
                        <div style="display:flex; flex-direction:column; gap:2px;">
                            <span style="display:inline-flex; align-items:center; gap:5px; font-size:11px; font-weight:750; color:#3730a3; background:#eef2ff; padding:2px 8px; border-radius:8px; border:1px solid #c7d2fe; width:fit-content;">
                                {{ $i->role_name ?? 'Staff Role' }}
                            </span>
                            @if(!empty($i->designation))
                            <span style="font-size:10px; color:#64748b; font-weight:600;">{{ $i->designation }}</span>
                            @endif
                        </div>
                    </td>
                    <td>
                        @if(!empty($i->branch_names) && count($i->branch_names) > 0)
                            <div style="display:flex; flex-wrap:wrap; gap:4px; max-width:200px;">
                                @foreach(array_slice($i->branch_names, 0, 2) as $bName)
                                <span class="branch-tag">{{ $bName }}</span>
                                @endforeach
                                @if(count($i->branch_names) > 2)
                                <span class="branch-tag">+{{ count($i->branch_names) - 2 }} more</span>
                                @endif
                            </div>
                        @else
                            <span style="font-size:11px; color:#94a3b8; font-style:italic;">All Branches</span>
                        @endif
                    </td>
                    <td>
                        <div style="display:flex; flex-direction:column;">
                            <span style="font-size:12px; font-weight:650; color:#1e293b;">{{ $i->inviter_name ?? 'System Admin' }}</span>
                            @if(!empty($i->inviter_email))
                            <span style="font-size:10px; color:#94a3b8;">{{ $i->inviter_email }}</span>
                            @endif
                        </div>
                    </td>
                    <td>
                        <span class="status-pill {{ $statusClass }}">
                            <span class="status-dot"></span>
                            {{ $computedStatus }}
                        </span>
                    </td>
                    <td>
                        <div style="display:flex; flex-direction:column; gap:1px;">
                            @if($isAccepted)
                            <span style="font-size:11px; font-weight:700; color:#047857;">
                                Accepted {{ \Carbon\Carbon::parse($i->accepted_at)->format('d M Y') }}
                            </span>
                            <span style="font-size:10px; color:#94a3b8;">{{ \Carbon\Carbon::parse($i->accepted_at)->diffForHumans() }}</span>
                            @elseif($isExpired)
                            <span style="font-size:11px; font-weight:700; color:#b91c1c;">
                                Expired {{ \Carbon\Carbon::parse($i->expires_at)->format('d M Y') }}
                            </span>
                            <span style="font-size:10px; color:#94a3b8;">{{ \Carbon\Carbon::parse($i->expires_at)->diffForHumans() }}</span>
                            @elseif(!empty($i->expires_at))
                            <span style="font-size:11px; font-weight:700; color:#b45309;">
                                Expires {{ \Carbon\Carbon::parse($i->expires_at)->format('d M') }}
                            </span>
                            <span style="font-size:10px; color:#94a3b8;">{{ \Carbon\Carbon::parse($i->expires_at)->diffForHumans() }}</span>
                            @else
                            <span style="font-size:11px; color:#94a3b8;">No expiry</span>
                            @endif
                        </div>
                    </td>
                    <td style="text-align:right;">
                        <a href="{{ route('platform-admin.invitations.show', $i->public_id ?? $i->id) }}" class="action-icon-btn" title="View Invitation Details">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" style="text-align:center; padding:40px 16px;">
                        <div style="display:flex; flex-direction:column; align-items:center; justify-content:center; gap:8px; color:var(--muted);">
                            <div style="width:42px; height:42px; border-radius:12px; background:#fffbeb; color:#d97706; display:flex; align-items:center; justify-content:center;">
                                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect width="20" height="16" x="2" y="4" rx="2"></rect><path d="m22 7-8.97 5.7a1.94 1.94 0 0 1-2.06 0L2 7"></path></svg>
                            </div>
                            <span style="font-size:13px; font-weight:700; color:#1e293b;">No employee invitations found.</span>
                            <span style="font-size:12px; color:var(--muted);">Try adjusting your search query or filter options.</span>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($invitations->hasPages())
    <div style="padding:14px 18px; border-top:1px solid var(--line);">
        {{ $invitations->links() }}
    </div>
    @endif
</div>
@endsection
