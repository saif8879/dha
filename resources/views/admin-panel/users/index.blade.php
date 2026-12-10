@extends('admin-panel.layout')
@section('title', 'Platform Users')

@section('content')
<style>
.users-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    flex-wrap: wrap;
    gap: 16px;
    margin-bottom: 20px;
}
.kpi-users-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 20px;
}
@media (max-width: 900px) {
    .kpi-users-grid {
        grid-template-columns: 1fr 1fr;
    }
}
@media (max-width: 520px) {
    .kpi-users-grid {
        grid-template-columns: 1fr;
    }
}
.kpi-user-card {
    background: #ffffff;
    border: 1px solid var(--line);
    border-radius: 12px;
    padding: 14px 16px;
    box-shadow: 0 3px 12px rgba(15, 23, 42, 0.04);
    transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
}
.kpi-user-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(15, 23, 42, 0.08);
}
.kpi-user-card .card-title {
    font-size: 11px;
    font-weight: 700;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 6px;
}
.kpi-user-card .card-val {
    font-size: 22px;
    font-weight: 850;
    color: var(--navy);
}

.table-users th {
    white-space: nowrap;
    background: #f8fafc;
}
.table-users td {
    vertical-align: middle;
}
.user-avatar-initial {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: #e0e7ff;
    color: #4338ca;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 13px;
    text-transform: uppercase;
}
.action-icon-btn {
    width: 32px;
    height: 32px;
    border-radius: 8px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    border: 1px solid transparent;
    cursor: pointer;
    transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
    padding: 0;
    text-decoration: none;
}
.action-icon-btn.view-btn {
    background: #eef5ff;
    color: #1677ff;
    border-color: #d4e5fb;
}
.action-icon-btn.view-btn:hover {
    background: #1677ff;
    color: #ffffff;
    border-color: #1677ff;
    transform: translateY(-2px);
    box-shadow: 0 4px 10px rgba(22, 119, 255, 0.3);
}
</style>

<div class="users-header">
    <div>
        <div style="display:flex; align-items:center; gap:8px; margin-bottom:4px;">
            <a href="{{ route('platform-admin.dashboard') }}" style="color:var(--muted); font-size:12px; font-weight:600;">Dashboard</a>
            <span style="color:var(--muted); font-size:12px;">/</span>
            <span style="color:var(--blue); font-size:12px; font-weight:700;">Users</span>
        </div>
        <h1 class="title">Platform Users & Access</h1>
        <div class="subtitle">Platform administrator accounts, tenant business owners, managers, and employee logins.</div>
    </div>
</div>

<!-- KPI Stats Grid -->
@php
    $totalUsers = \Illuminate\Support\Facades\DB::table('users')->whereNull('deleted_at')->count();
    $activeUsers = \Illuminate\Support\Facades\DB::table('users')->whereNull('deleted_at')->where('status', 'active')->count();
    $suspendedUsers = \Illuminate\Support\Facades\DB::table('users')->whereNull('deleted_at')->where('status', 'suspended')->count();
    $superAdmins = \Illuminate\Support\Facades\DB::table('users')->whereNull('deleted_at')->where('platform_role', 'super_admin')->count();
@endphp

<div class="kpi-users-grid">
    <div class="kpi-user-card" style="border-left: 3px solid #4f46e5;">
        <div class="card-title">Total Users</div>
        <div class="card-val" style="color:#4f46e5;">{{ number_format($totalUsers) }}</div>
    </div>
    <div class="kpi-user-card" style="border-left: 3px solid #10b981;">
        <div class="card-title">Active Accounts</div>
        <div class="card-val" style="color:#059669;">{{ number_format($activeUsers) }}</div>
    </div>
    <div class="kpi-user-card" style="border-left: 3px solid #ef4444;">
        <div class="card-title">Suspended Accounts</div>
        <div class="card-val" style="color:#dc2626;">{{ number_format($suspendedUsers) }}</div>
    </div>
    <div class="kpi-user-card" style="border-left: 3px solid #8b5cf6;">
        <div class="card-title">Platform Super Admins</div>
        <div class="card-val" style="color:#7c3aed;">{{ number_format($superAdmins) }}</div>
    </div>
</div>

<!-- Search & Status Filter -->
<form class="filter" method="GET" action="{{ route('platform-admin.users.index') }}">
    <input class="input" name="q" value="{{ $q }}" placeholder="Search user name, email, or mobile...">
    <select name="status">
        <option value="">All Statuses</option>
        <option value="active" @selected($status === 'active')>Active</option>
        <option value="suspended" @selected($status === 'suspended')>Suspended</option>
        <option value="inactive" @selected($status === 'inactive')>Inactive</option>
        <option value="pending" @selected($status === 'pending')>Pending</option>
    </select>
    <button type="submit" class="btn">Filter</button>
    @if($q || $status)
        <a href="{{ route('platform-admin.users.index') }}" class="btn secondary">Reset</a>
    @endif
</form>

<!-- Users Table View -->
<div class="card table-wrap">
    <table class="table-users">
        <thead>
            <tr>
                <th>User Account</th>
                <th>Contact Info</th>
                <th>Tenants Count</th>
                <th>Platform Role</th>
                <th>Last Login</th>
                <th>Status</th>
                <th style="text-align: right;">Action</th>
            </tr>
        </thead>
        <tbody>
            @forelse($users as $u)
            <tr>
                <!-- User Account -->
                <td>
                    <div style="display:flex; align-items:center; gap:10px;">
                        <div class="user-avatar-initial">
                            {{ mb_substr($u->name, 0, 1) }}
                        </div>
                        <div>
                            <b><a href="{{ route('platform-admin.users.show', $u->public_id) }}" style="color:var(--navy); font-size:14px;">{{ $u->name }}</a></b>
                            <div style="font-size:11px; color:#94a3b8;">{{ $u->public_id }}</div>
                        </div>
                    </div>
                </td>

                <!-- Contact Info -->
                <td>
                    <div style="font-weight:600; font-size:13px;">{{ $u->email }}</div>
                    @if(!empty($u->mobile))
                        <div style="font-size:11px; color:var(--muted);">{{ $u->mobile_country_code }} {{ $u->mobile }}</div>
                    @endif
                </td>

                <!-- Tenants Count -->
                <td>
                    <span class="badge" style="background:#e0f2fe; color:#0369a1; font-weight:700;">
                        {{ $u->business_count }} {{ Str::plural('Tenant', $u->business_count) }}
                    </span>
                </td>

                <!-- Platform Role -->
                <td>
                    <span class="badge" style="background:#f3e8ff; color:#7c3aed; text-transform:uppercase; font-size:10px;">
                        {{ str_replace('_', ' ', $u->platform_role) }}
                    </span>
                </td>

                <!-- Last Login -->
                <td>
                    <div style="font-size:12px; font-weight:600;">
                        {{ $u->last_login_at ? \Carbon\Carbon::parse($u->last_login_at)->format('d M Y, h:i A') : 'Never' }}
                    </div>
                    @if(!empty($u->last_login_at))
                        <div style="font-size:10px; color:var(--muted);">{{ \Carbon\Carbon::parse($u->last_login_at)->diffForHumans() }}</div>
                    @endif
                </td>

                <!-- Status -->
                <td>
                    <span class="badge {{ $u->status === 'active' ? 'active' : ($u->status === 'suspended' ? 'failed' : '') }}">
                        {{ ucfirst($u->status) }}
                    </span>
                </td>

                <!-- Action -->
                <td style="text-align: right;">
                    <div class="split" style="justify-content: flex-end; gap:8px;">
                        <a href="{{ route('platform-admin.users.show', $u->public_id) }}" 
                           class="action-icon-btn view-btn" 
                           title="View User Details">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </a>
                        @if($u->id !== auth()->id())
                        <form class="split" method="post" action="{{ route('platform-admin.users.status', $u->public_id) }}" style="display:inline-flex; gap:4px;">
                            @csrf
                            @method('PATCH')
                            <select name="status" style="padding:4px 8px; font-size:11px; height:32px; border-radius:8px;">
                                <option value="active" @selected($u->status==='active')>Active</option>
                                <option value="suspended" @selected($u->status==='suspended')>Suspended</option>
                                <option value="inactive" @selected($u->status==='inactive')>Inactive</option>
                                <option value="pending" @selected($u->status==='pending')>Pending</option>
                            </select>
                            <input class="input" name="confirm_target" placeholder="User email" required style="width:130px; height:32px; min-height:32px; padding:4px 8px; font-size:11px; border-radius:8px;">
                            <input class="input" name="reason" minlength="10" maxlength="500" placeholder="Reason (min 10 chars)" required style="width:140px; height:32px; min-height:32px; padding:4px 8px; font-size:11px; border-radius:8px;">
                            <button type="submit" class="btn secondary" style="padding:4px 10px; font-size:11px; height:32px; border-radius:8px;">Update</button>
                        </form>
                        @else
                            <span class="badge active" style="font-size:10px;">Current Admin</span>
                        @endif
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="7" style="text-align: center; padding: 40px 20px; color: var(--muted);">
                    <div style="font-size: 15px; font-weight: 700; margin-bottom: 4px;">No users found</div>
                    <div style="font-size: 12px;">No accounts matched your search criteria.</div>
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
    <div class="pagination" style="padding: 16px 20px;">
        {{ $users->links() }}
    </div>
</div>
@endsection
