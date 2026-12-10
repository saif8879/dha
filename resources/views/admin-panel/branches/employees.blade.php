@extends('admin-panel.layout') 
@section('title', 'Employees - ' . $branch->name) 
@section('content')
<div class="split" style="margin-bottom:16px">
    <div>
        <div style="font-size:12px;color:var(--muted);margin-bottom:4px">
            <a href="{{ route('platform-admin.businesses.index') }}" style="color:var(--blue)">Businesses</a> / 
            <a href="{{ route('platform-admin.businesses.show', $branch->business_public_id) }}" style="color:var(--blue)">{{ $branch->business_name }}</a> / 
            <a href="{{ route('platform-admin.branches.show', $branch->public_id) }}" style="color:var(--blue)">{{ $branch->name }}</a> / 
            <span>Employees</span>
        </div>
        <h1 class="title" style="margin:0">Branch Employees & Staff</h1>
        <div class="subtitle" style="margin-top:4px">
            Stationed at <b>{{ $branch->name }}</b> (<code>{{ $branch->code }}</code>) &bull; Tenant: <b>{{ $branch->business_name }}</b>
        </div>
    </div>
    <div class="right split">
        <a href="{{ route('platform-admin.branches.show', $branch->public_id) }}" class="btn secondary">&larr; Back to {{ $branch->name }}</a>
        <a href="{{ route('platform-admin.branches.index', ['business_id' => $branch->business_id]) }}" class="btn secondary">All Branches</a>
    </div>
</div>

<form class="filter" method="GET" action="{{ route('platform-admin.branches.employees', $branch->public_id) }}" style="align-items:center">
    <input class="input" name="q" value="{{ $q }}" placeholder="Search employees by name, email, mobile, or role...">
    <button class="btn">Search</button>
    @if($q)
        <a href="{{ route('platform-admin.branches.employees', $branch->public_id) }}" class="btn secondary" style="padding:9px 13px">Reset</a>
    @endif
</form>

<div class="card table-wrap">
    <table>
        <thead>
            <tr>
                <th>Employee Info</th>
                <th>Contact Details</th>
                <th>Assigned Role</th>
                <th>Platform Role</th>
                <th>Status</th>
                <th>Assigned Date</th>
                <th style="text-align:right">Action</th>
            </tr>
        </thead>
        <tbody>
            @forelse($employees as $emp)
            <tr>
                <td>
                    <div style="font-weight:700;font-size:14px;color:var(--navy)">
                        <a href="{{ route('platform-admin.users.show', $emp->public_id) }}" style="color:var(--navy)">{{ $emp->name }}</a>
                    </div>
                    <div style="font-size:11px;color:var(--muted);margin-top:2px">
                        ID: <code>{{ $emp->public_id }}</code>
                    </div>
                </td>
                <td>
                    <div style="font-size:13px">{{ $emp->email }}</div>
                    @if($emp->mobile)
                        <div style="font-size:11px;color:var(--muted)">{{ $emp->mobile_country_code ? $emp->mobile_country_code.' ' : '' }}{{ $emp->mobile }}</div>
                    @endif
                </td>
                <td>
                    <span class="badge" style="background:#e0efff;color:var(--blue);font-weight:700">
                        {{ $emp->role_name ?? 'Team Member' }}
                    </span>
                </td>
                <td>
                    <span class="badge" style="background:#f1f5f9;color:#334155">
                        {{ $emp->platform_role ?? 'user' }}
                    </span>
                </td>
                <td>
                    <span class="badge {{ $emp->user_status === 'active' ? 'active' : 'suspended' }}">
                        {{ ucfirst($emp->user_status ?? 'active') }}
                    </span>
                </td>
                <td style="font-size:12px;color:var(--muted)">
                    {{ $emp->assigned_at ? \Carbon\Carbon::parse($emp->assigned_at)->format('d M Y') : '—' }}
                </td>
                <td style="text-align:right">
                    <a href="{{ route('platform-admin.users.show', $emp->public_id) }}" class="action-icon-btn" title="View Employee Details">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                    </a>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="7" style="text-align:center;padding:36px;color:var(--muted)">
                    <div style="font-size:24px;margin-bottom:6px">👥</div>
                    <b>No employees found</b>
                    <p style="font-size:12px;margin:4px 0 0">No employee records match the search or filter criteria for this branch.</p>
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div style="margin-top:14px">
    {{ $employees->links() }}
</div>
@endsection
