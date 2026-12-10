@extends('admin-panel.layout') 
@section('title', $branch->name . ' - Branch Details') 
@section('content')
<div class="split" style="margin-bottom:16px">
    <div>
        <div style="font-size:12px;color:var(--muted);margin-bottom:4px">
            <a href="{{ route('platform-admin.businesses.index') }}" style="color:var(--blue)">Businesses</a> / 
            <a href="{{ route('platform-admin.businesses.show', $branch->business_public_id) }}" style="color:var(--blue)">{{ $branch->business_name }}</a> / 
            <a href="{{ route('platform-admin.branches.index', ['business_id' => $branch->business_id]) }}" style="color:var(--blue)">Branches</a> / 
            <span>{{ $branch->name }}</span>
        </div>
        <div style="display:flex;align-items:center;gap:10px">
            <h1 class="title" style="margin:0">{{ $branch->name }}</h1>
            @if($branch->is_head_office)
                <span class="badge" style="background:#fef3c7;color:#92400e;font-size:11px;padding:3px 8px">★ Head Office</span>
            @endif
            <span class="badge {{ $branch->status === 'active' ? 'active' : 'suspended' }}">
                {{ ucfirst($branch->status) }}
            </span>
        </div>
        <div class="subtitle" style="margin-top:4px">
            Code: <code>{{ $branch->code }}</code> &bull; Public ID: <code>{{ $branch->public_id }}</code> &bull; Business: <b>{{ $branch->business_name }}</b>
        </div>
    </div>
    <div class="right split">
        <a href="{{ route('platform-admin.branches.employees', $branch->public_id) }}" class="btn" style="display:inline-flex;align-items:center;gap:6px">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
            <span>View All Employees ({{ $branch->assigned_staff_count }})</span>
        </a>
        <a href="{{ route('platform-admin.branches.index', ['business_id' => $branch->business_id]) }}" class="btn secondary">&larr; Back to Branches</a>
        <a href="{{ route('platform-admin.businesses.show', $branch->business_public_id) }}" class="btn secondary">View Business</a>
    </div>
</div>

<div class="grid kpis" style="grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); margin-bottom: 20px;">
    <a href="{{ route('platform-admin.branches.employees', $branch->public_id) }}" class="card kpi" style="border-left:4px solid var(--blue);text-decoration:none;cursor:pointer;display:block">
        <div class="split" style="justify-content:space-between">
            <span style="color:var(--navy);font-weight:700">Assigned Employees</span>
            <span style="font-size:11px;color:var(--blue);font-weight:600">View list &rarr;</span>
        </div>
        <b style="color:var(--blue);font-size:28px">{{ $branch->assigned_staff_count }}</b>
        <span>active staff members</span>
    </a>
    <div class="card kpi">
        <span>Parent Business</span>
        <b style="font-size:18px;margin-top:6px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap" title="{{ $branch->business_name }}">
            <a href="{{ route('platform-admin.businesses.show', $branch->business_public_id) }}" style="color:var(--blue)">{{ $branch->business_name }}</a>
        </b>
        <span style="margin-top:4px">Tenant ID: <code>{{ $branch->business_public_id }}</code></span>
    </div>
    <div class="card kpi">
        <span>Branch Manager</span>
        <b style="font-size:18px;margin-top:6px">
            {{ $branch->manager_name ?? 'Not Assigned' }}
        </b>
        <span>{{ $branch->manager_email ?? 'No manager contact' }}</span>
    </div>
    <div class="card kpi">
        <span>Timezone & Status</span>
        <b style="font-size:18px;margin-top:6px">{{ $branch->timezone ?? 'Asia/Kolkata' }}</b>
        <span>Registered {{ \Carbon\Carbon::parse($branch->created_at)->format('d M Y') }}</span>
    </div>
</div>

<div class="grid row2" style="margin-bottom:20px">
    <div class="card">
        <h3 style="margin-top:0;margin-bottom:12px;font-size:16px;color:var(--navy)">Branch Overview</h3>
        <table style="width:100%">
            <tr>
                <td style="width:140px;color:var(--muted);font-weight:600">Branch Name</td>
                <td><b>{{ $branch->name }}</b></td>
            </tr>
            <tr>
                <td style="color:var(--muted);font-weight:600">Branch Code</td>
                <td><code>{{ $branch->code }}</code></td>
            </tr>
            <tr>
                <td style="color:var(--muted);font-weight:600">Public ID</td>
                <td><code>{{ $branch->public_id }}</code></td>
            </tr>
            <tr>
                <td style="color:var(--muted);font-weight:600">Head Office</td>
                <td>{{ $branch->is_head_office ? 'Yes (Primary Tenant HQ)' : 'No (Standard Branch)' }}</td>
            </tr>
            <tr>
                <td style="color:var(--muted);font-weight:600">Status</td>
                <td><span class="badge {{ $branch->status === 'active' ? 'active' : 'suspended' }}">{{ ucfirst($branch->status) }}</span></td>
            </tr>
            @if($branch->description)
            <tr>
                <td style="color:var(--muted);font-weight:600">Description</td>
                <td>{{ $branch->description }}</td>
            </tr>
            @endif
        </table>
    </div>

    <div class="card">
        <h3 style="margin-top:0;margin-bottom:12px;font-size:16px;color:var(--navy)">Contact & Location</h3>
        <table style="width:100%">
            <tr>
                <td style="width:120px;color:var(--muted);font-weight:600">Phone</td>
                <td>{{ $branch->phone ? ($branch->phone_country_code ? $branch->phone_country_code.' ' : '').$branch->phone : '—' }}</td>
            </tr>
            <tr>
                <td style="color:var(--muted);font-weight:600">Email</td>
                <td>{{ $branch->email ?? '—' }}</td>
            </tr>
            <tr>
                <td style="color:var(--muted);font-weight:600">Address Line 1</td>
                <td>{{ $branch->address_line1 ?? '—' }}</td>
            </tr>
            @if(!empty($branch->address_line2))
            <tr>
                <td style="color:var(--muted);font-weight:600">Address Line 2</td>
                <td>{{ $branch->address_line2 }}</td>
            </tr>
            @endif
            <tr>
                <td style="color:var(--muted);font-weight:600">Postal / PIN Code</td>
                <td>{{ $branch->address_postal_code ?? '—' }}</td>
            </tr>
            <tr>
                <td style="color:var(--muted);font-weight:600">Timezone</td>
                <td>{{ $branch->timezone ?? 'Asia/Kolkata' }}</td>
            </tr>
        </table>
    </div>
</div>

<div class="card">
    <div class="split" style="justify-content:space-between;align-items:center;margin-bottom:14px">
        <div>
            <h3 style="margin:0;font-size:16px;color:var(--navy)">Assigned Branch Employees</h3>
            <div style="font-size:12px;color:var(--muted);margin-top:3px">Staff members, managers, and operators stationed at this location</div>
        </div>
        <a href="{{ route('platform-admin.branches.employees', $branch->public_id) }}" class="btn secondary" style="font-size:12px;padding:6px 12px">
            View All {{ $branch->assigned_staff_count }} Employees &rarr;
        </a>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Employee Name</th>
                    <th>Contact Info</th>
                    <th>Role in Business</th>
                    <th>Status</th>
                    <th>Assigned Date</th>
                    <th style="text-align:right">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($employees as $emp)
                <tr>
                    <td>
                        <div style="font-weight:700;font-size:13px;color:var(--navy)">{{ $emp->name }}</div>
                        <div style="font-size:11px;color:var(--muted)">ID: <code>{{ $emp->public_id }}</code></div>
                    </td>
                    <td>
                        <div style="font-size:12px">{{ $emp->email }}</div>
                        @if($emp->mobile)
                            <div style="font-size:11px;color:var(--muted)">{{ $emp->mobile }}</div>
                        @endif
                    </td>
                    <td>
                        <span class="badge" style="background:#e0efff;color:var(--blue);font-weight:600">
                            {{ $emp->role_name ?? 'Employee' }}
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
                    <td colspan="6" style="text-align:center;padding:28px;color:var(--muted)">
                        No employees have been assigned to this branch yet.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
