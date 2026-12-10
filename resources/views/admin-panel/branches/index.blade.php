@extends('admin-panel.layout') 
@section('title', 'Branches Directory') 
@section('content')
<div class="split" style="margin-bottom:14px">
    <div>
        <h1 class="title">Branches & Locations Directory</h1>
        <div class="subtitle">Complete multi-tenant branch locations, head offices, managers, contacts, and staff assignments.</div>
    </div>
    <div class="right split">
        <a href="{{ route('platform-admin.tenant-governance.index') }}" class="btn secondary" style="display:inline-flex;align-items:center;gap:6px">&larr; Back to Tenant Governance</a>
        <a href="{{ route('platform-admin.dashboard') }}" class="btn secondary" style="display:inline-flex;align-items:center;gap:6px">Dashboard</a>
    </div>
</div>

<div style="display:flex;gap:8px;margin-bottom:16px;border-bottom:1px solid var(--line);padding-bottom:12px">
    <a href="{{ route('platform-admin.businesses.index') }}" class="btn secondary" style="padding:8px 16px;font-size:13px;display:inline-flex;align-items:center;gap:7px">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="2" width="16" height="20" rx="2" ry="2"></rect><path d="M9 22v-4h6v4"></path><path d="M8 6h.01"></path><path d="M16 6h.01"></path><path d="M12 6h.01"></path><path d="M12 10h.01"></path><path d="M12 14h.01"></path><path d="M16 10h.01"></path><path d="M16 14h.01"></path><path d="M8 10h.01"></path><path d="M8 14h.01"></path></svg>
        <span>Businesses Directory</span>
    </a>
    <a href="{{ route('platform-admin.branches.index') }}" class="btn" style="padding:8px 16px;font-size:13px;display:inline-flex;align-items:center;gap:7px">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="6" y1="3" x2="6" y2="15"></line><circle cx="18" cy="6" r="3"></circle><circle cx="6" cy="18" r="3"></circle><path d="M18 9a9 9 0 0 1-9 9"></path></svg>
        <span>Branches Directory</span>
    </a>
</div>

@if(!empty($filterBusiness))
<div style="background:#e7f1ff;border:1px solid #cbe0fc;padding:12px 16px;border-radius:12px;margin-bottom:14px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px">
    <div style="display:flex;align-items:center;gap:10px">
        <span style="font-size:18px">🏢</span>
        <div>
            <div style="font-size:13px;color:var(--navy)">
                Showing branches for business: <a href="{{ route('platform-admin.businesses.show', $filterBusiness->public_id) }}" style="font-weight:700;color:var(--blue)">{{ $filterBusiness->name }}</a>
                <span class="badge" style="background:var(--blue);color:#fff;margin-left:6px;font-weight:700">{{ $branches->total() }} {{ Str::plural('branch', $branches->total()) }}</span>
            </div>
            <div style="font-size:11px;color:var(--muted);margin-top:2px">ID: <code>{{ $filterBusiness->public_id }}</code></div>
        </div>
    </div>
    <a href="{{ route('platform-admin.branches.index') }}" class="btn secondary" style="padding:6px 12px;font-size:12px">&times; View All Branches (Clear Filter)</a>
</div>
@endif

<div style="display:flex;gap:10px;margin-bottom:14px;flex-wrap:wrap">
    <a href="{{ route('platform-admin.branches.index', array_filter(['q' => $q, 'business_id' => $businessId])) }}" class="btn {{ empty($status) ? '' : 'secondary' }}" style="padding:7px 14px;font-size:12px">
        All Branches <span class="badge" style="background:#ffffff30;color:inherit;margin-left:4px">{{ $stats['total'] }}</span>
    </a>
    <a href="{{ route('platform-admin.branches.index', array_filter(['q' => $q, 'status' => 'active', 'business_id' => $businessId])) }}" class="btn {{ $status === 'active' ? '' : 'secondary' }}" style="padding:7px 14px;font-size:12px">
        Active <span class="badge active" style="margin-left:4px">{{ $stats['active'] }}</span>
    </a>
    <a href="{{ route('platform-admin.branches.index', array_filter(['q' => $q, 'status' => 'inactive', 'business_id' => $businessId])) }}" class="btn {{ $status === 'inactive' ? '' : 'secondary' }}" style="padding:7px 14px;font-size:12px">
        Inactive <span class="badge" style="background:#e2e8f0;color:#475569;margin-left:4px">{{ $stats['inactive'] }}</span>
    </a>
    <span class="btn secondary" style="padding:7px 14px;font-size:12px;cursor:default">
        Head Offices <span class="badge" style="background:#fef3c7;color:#92400e;margin-left:4px">{{ $stats['head_offices'] }}</span>
    </span>
</div>

<form class="filter" method="GET" action="{{ route('platform-admin.branches.index') }}" style="align-items:center">
    @if(!empty($businessId))
        <input type="hidden" name="business_id" value="{{ $businessId }}">
    @endif
    <input class="input" name="q" value="{{ $q }}" placeholder="Search by branch name, code, business, manager, email, phone, or public ID...">
    <select name="status" class="input" style="min-width:140px">
        <option value="">All Statuses</option>
        <option value="active" @selected($status === 'active')>Active</option>
        <option value="inactive" @selected($status === 'inactive')>Inactive</option>
    </select>
    <button class="btn">Search</button>
    @if($q || $status || $businessId)
        <a href="{{ route('platform-admin.branches.index', array_filter(['business_id' => $businessId])) }}" class="btn secondary" style="padding:9px 13px">Reset</a>
    @endif
</form>

<div class="card table-wrap">
    <table>
        <thead>
            <tr>
                <th>Branch Info</th>
                <th>Parent Business</th>
                <th>Branch Manager</th>
                <th>Contact</th>
                <th>Location & Timezone</th>
                <th>Staff Volume</th>
                <th>Status & Date</th>
                <th style="text-align:right">Actions</th>
            </tr>
        </thead>
        <tbody>
            @forelse($branches as $b)
            <tr>
                <td>
                    <div style="font-weight:700;font-size:14px;display:flex;align-items:center;gap:6px">
                        <a href="{{ route('platform-admin.branches.show', $b->public_id) }}" style="color:var(--navy);font-weight:700" title="Click to view details of {{ $b->name }}">
                            {{ $b->name }}
                        </a>
                        @if($b->is_head_office)
                            <span class="badge" style="background:#fef3c7;color:#92400e;font-size:10px;padding:2px 6px">★ Head Office</span>
                        @endif
                    </div>
                    <div style="font-size:11px;color:var(--muted);margin-top:2px;display:flex;gap:6px;align-items:center">
                        <span class="badge" style="padding:2px 6px;font-size:10px;background:#edf2f7;color:#4a5568">Code: {{ $b->code }}</span>
                        <span>ID: <code style="font-size:10px">{{ $b->public_id }}</code></span>
                    </div>
                    @if($b->description)
                        <div style="font-size:11px;color:#64748b;margin-top:3px;max-width:280px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis" title="{{ $b->description }}">
                            {{ $b->description }}
                        </div>
                    @endif
                </td>
                <td>
                    <div>
                        <a href="{{ route('platform-admin.businesses.show', $b->business_public_id) }}" style="color:var(--blue);font-weight:700">
                            {{ $b->business_name }}
                        </a>
                    </div>
                    <div style="font-size:11px;color:var(--muted)">
                        ID: <code style="font-size:10px">{{ $b->business_public_id }}</code>
                    </div>
                </td>
                <td>
                    @if($b->manager_name)
                        <div style="font-weight:600">{{ $b->manager_name }}</div>
                        <div style="font-size:11px;color:var(--muted)">{{ $b->manager_email }}</div>
                        @if($b->manager_mobile)
                            <div style="font-size:11px;color:#475569">{{ $b->manager_mobile }}</div>
                        @endif
                    @else
                        <span style="font-size:12px;color:var(--muted);font-style:italic">Not Assigned</span>
                    @endif
                </td>
                <td>
                    @if($b->phone)
                        <div style="font-weight:500">{{ $b->phone_country_code ? $b->phone_country_code.' ' : '' }}{{ $b->phone }}</div>
                    @endif
                    @if($b->email)
                        <div style="font-size:11px;color:var(--muted)">{{ $b->email }}</div>
                    @endif
                    @if(!$b->phone && !$b->email)
                        <span style="font-size:11px;color:var(--muted)">—</span>
                    @endif
                </td>
                <td>
                    @if($b->address_line1)
                        <div style="font-size:12px">{{ $b->address_line1 }}</div>
                    @endif
                    <div style="font-size:11px;color:var(--muted);display:flex;gap:6px">
                        @if($b->address_postal_code)
                            <span>PIN: {{ $b->address_postal_code }}</span>
                        @endif
                        @if($b->timezone)
                            <span>TZ: {{ $b->timezone }}</span>
                        @endif
                    </div>
                    @if(!$b->address_line1 && !$b->timezone)
                        <span style="font-size:11px;color:var(--muted)">—</span>
                    @endif
                </td>
                <td>
                    <a href="{{ route('platform-admin.branches.employees', $b->public_id) }}" class="badge" style="background:#e0f2fe;color:#0369a1;font-weight:700;display:inline-flex;align-items:center;gap:5px;text-decoration:none;padding:5px 9px;border-radius:8px;transition:all .15s" title="Click to view employees of {{ $b->name }}">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                        <b>{{ $b->assigned_staff_count }}</b> {{ Str::plural('employee', $b->assigned_staff_count) }} &rarr;
                    </a>
                </td>
                <td>
                    <div>
                        <span class="badge {{ $b->status === 'active' ? 'active' : 'suspended' }}">
                            {{ ucfirst($b->status) }}
                        </span>
                    </div>
                    <div style="font-size:11px;color:var(--muted);margin-top:4px">
                        {{ \Carbon\Carbon::parse($b->created_at)->format('d M Y') }}
                    </div>
                </td>
                <td style="text-align:right">
                    <a href="{{ route('platform-admin.branches.show', $b->public_id) }}" class="action-icon-btn" title="View Branch Details">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                    </a>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="8" style="text-align:center;padding:36px;color:var(--muted)">
                    <div style="font-size:24px;margin-bottom:6px">🏢</div>
                    <b>No branches found</b>
                    <p style="font-size:12px;margin:4px 0 0">No branch records match the current filter or search criteria.</p>
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div style="margin-top:14px">
    {{ $branches->links() }}
</div>
@endsection
