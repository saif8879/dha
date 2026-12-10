@extends('admin-panel.layout') 
@section('title', 'Businesses Directory') 
@section('content')
<div class="split" style="margin-bottom:14px">
    <div>
        <h1 class="title">Businesses & Tenants Directory</h1>
        <div class="subtitle">Complete multi-tenant registry with live owner, contact, operational volume, AI capabilities, and wallet details.</div>
    </div>
    <div class="right split">
        <a href="{{ route('platform-admin.tenant-governance.index') }}" class="btn secondary" style="display:inline-flex;align-items:center;gap:6px">&larr; Back to Tenant Governance</a>
        <a href="{{ route('platform-admin.dashboard') }}" class="btn secondary" style="display:inline-flex;align-items:center;gap:6px">Dashboard</a>
    </div>
</div>

<div style="display:flex;gap:8px;margin-bottom:16px;border-bottom:1px solid var(--line);padding-bottom:12px">
    <a href="{{ route('platform-admin.businesses.index') }}" class="btn" style="padding:8px 16px;font-size:13px;display:inline-flex;align-items:center;gap:7px">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="2" width="16" height="20" rx="2" ry="2"></rect><path d="M9 22v-4h6v4"></path><path d="M8 6h.01"></path><path d="M16 6h.01"></path><path d="M12 6h.01"></path><path d="M12 10h.01"></path><path d="M12 14h.01"></path><path d="M16 10h.01"></path><path d="M16 14h.01"></path><path d="M8 10h.01"></path><path d="M8 14h.01"></path></svg>
        <span>Businesses Directory</span>
    </a>
    <a href="{{ route('platform-admin.branches.index') }}" class="btn secondary" style="padding:8px 16px;font-size:13px;display:inline-flex;align-items:center;gap:7px">
        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="6" y1="3" x2="6" y2="15"></line><circle cx="18" cy="6" r="3"></circle><circle cx="6" cy="18" r="3"></circle><path d="M18 9a9 9 0 0 1-9 9"></path></svg>
        <span>Branches Directory</span>
    </a>
</div>

<div style="display:flex;gap:10px;margin-bottom:14px;flex-wrap:wrap">
    <a href="{{ route('platform-admin.businesses.index', array_filter(['q' => $q])) }}" class="btn {{ empty($status) ? '' : 'secondary' }}" style="padding:7px 14px;font-size:12px">
        All Businesses <span class="badge" style="background:#ffffff30;color:inherit;margin-left:4px">{{ $stats['total'] }}</span>
    </a>
    <a href="{{ route('platform-admin.businesses.index', array_filter(['q' => $q, 'status' => 'active'])) }}" class="btn {{ $status === 'active' ? '' : 'secondary' }}" style="padding:7px 14px;font-size:12px">
        Active <span class="badge active" style="margin-left:4px">{{ $stats['active'] }}</span>
    </a>
    <a href="{{ route('platform-admin.businesses.index', array_filter(['q' => $q, 'status' => 'suspended'])) }}" class="btn {{ $status === 'suspended' ? '' : 'secondary' }}" style="padding:7px 14px;font-size:12px">
        Suspended <span class="badge suspended" style="margin-left:4px">{{ $stats['suspended'] }}</span>
    </a>
    <a href="{{ route('platform-admin.businesses.index', array_filter(['q' => $q, 'status' => 'inactive'])) }}" class="btn {{ $status === 'inactive' ? '' : 'secondary' }}" style="padding:7px 14px;font-size:12px">
        Inactive <span class="badge" style="background:#e2e8f0;color:#475569;margin-left:4px">{{ $stats['inactive'] }}</span>
    </a>
</div>

<form class="filter" method="GET" action="{{ route('platform-admin.businesses.index') }}" style="align-items:center">
    <input class="input" name="q" value="{{ $q }}" placeholder="Search by name, legal name, email, phone, GST, owner, or public ID...">
    <select name="status" class="input" style="min-width:140px">
        <option value="">All Statuses</option>
        <option value="active" @selected($status === 'active')>Active</option>
        <option value="suspended" @selected($status === 'suspended')>Suspended</option>
        <option value="inactive" @selected($status === 'inactive')>Inactive</option>
    </select>
    <button class="btn">Search</button>
    @if($q || $status)
        <a href="{{ route('platform-admin.businesses.index') }}" class="btn secondary" style="padding:9px 13px">Reset</a>
    @endif
</form>

<div class="card table-wrap">
    <table>
        <thead>
            <tr>
                <th>Business Info</th>
                <th>Category & Locale</th>
                <th>Owner Details</th>
                <th>Contact & Tax</th>
                <th>Operations</th>
                <th>CRM Volume</th>
                <th>AI & Credits</th>
                <th>Status & Date</th>
                <th style="text-align:right">Action</th>
            </tr>
        </thead>
        <tbody>
            @forelse($businesses as $b)
            <tr>
                <td>
                    <a href="{{ route('platform-admin.businesses.show', $b->public_id) }}" style="color:var(--blue);font-weight:700">
                        {{ $b->name }}
                    </a>
                    @if(!empty($b->legal_name) && $b->legal_name !== $b->name)
                        <br><small style="color:var(--muted)">Legal: {{ $b->legal_name }}</small>
                    @endif
                    <br><small style="font-family:monospace;color:var(--muted)">{{ $b->public_id }}</small>
                    @if(!empty($b->slug))
                        <small style="color:#94a3b8"> / {{ $b->slug }}</small>
                    @endif
                </td>
                <td>
                    <span class="badge" style="background:#f1f5f9;color:#334155;font-weight:600">
                        {{ $b->category_name ?? 'General' }}
                    </span>
                    <br><small style="color:var(--muted)">{{ $b->language_name ?? 'English' }} &bull; {{ $b->currency_code ?? 'INR' }}</small>
                    <br><small style="color:#94a3b8">{{ $b->timezone ?? 'Asia/Kolkata' }}</small>
                </td>
                <td>
                    <b>{{ $b->owner_name ?? 'N/A' }}</b>
                    <br><small style="color:var(--muted)">{{ $b->owner_email ?? '-' }}</small>
                    @if(!empty($b->owner_mobile))
                        <br><small style="color:#64748b">{{ $b->owner_mobile_country_code ?? '+91' }} {{ $b->owner_mobile }}</small>
                    @endif
                </td>
                <td>
                    @if(!empty($b->email))
                        <small style="display:block;color:var(--ink)">{{ $b->email }}</small>
                    @endif
                    @if(!empty($b->phone))
                        <small style="display:block;color:var(--muted)">{{ $b->phone_country_code ?? '+91' }} {{ $b->phone }}</small>
                    @endif
                    @if(!empty($b->gst_number))
                        <small style="display:block;color:#0284c7;font-weight:600">GST: {{ $b->gst_number }}</small>
                    @endif
                    @if(empty($b->email) && empty($b->phone) && empty($b->gst_number))
                        <span style="color:var(--muted)">-</span>
                    @endif
                </td>
                <td>
                    <a href="{{ route('platform-admin.branches.index', ['business_id' => $b->id]) }}" class="badge" style="background:#e7f1ff;color:var(--blue);font-weight:700;display:inline-flex;align-items:center;gap:5px;text-decoration:none;padding:5px 8px;border-radius:8px;transition:all .15s" title="Click to view all {{ $b->branch_count }} branches for {{ $b->name }}">
                        <svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="6" y1="3" x2="6" y2="15"></line><circle cx="18" cy="6" r="3"></circle><circle cx="6" cy="18" r="3"></circle><path d="M18 9a9 9 0 0 1-9 9"></path></svg>
                        <b>{{ $b->branch_count }}</b> branches &rarr;
                    </a>
                    <div style="margin-top:4px">
                        <small style="color:var(--muted);font-weight:600">{{ $b->member_count }} {{ Str::plural('member', $b->member_count) }}</small>
                    </div>
                </td>
                <td>
                    <b>{{ $b->lead_count }}</b> <small style="color:var(--muted)">leads</small><br>
                    <b>{{ $b->customer_count }}</b> <small style="color:var(--muted)">customers</small>
                </td>
                <td>
                    <b>{{ number_format($b->balance ?? 0) }}</b> <small style="color:var(--muted)">credits</small>
                    <br><small style="color:{{ ($b->training_percentage ?? 0) > 0 ? 'var(--good)' : 'var(--muted)' }}">
                        AI Training: {{ round($b->training_percentage ?? 0) }}%
                    </small>
                    <div style="margin-top:4px;display:flex;gap:4px">
                        @if($b->ai_enabled)
                            <span class="badge" style="background:#e0f2fe;color:#0284c7;font-size:10px;padding:2px 6px">AI Active</span>
                        @endif
                        @if($b->whatsapp_enabled)
                            <span class="badge" style="background:#dcfce7;color:#15803d;font-size:10px;padding:2px 6px">WA ({{ $b->whatsapp_count }})</span>
                        @endif
                    </div>
                </td>
                <td>
                    <span class="badge {{ $b->status }}">{{ ucfirst($b->status) }}</span>
                    <br><small style="color:var(--muted)">{{ \Illuminate\Support\Carbon::parse($b->created_at)->format('d M Y') }}</small>
                </td>
                <td style="text-align:right">
                    <a href="{{ route('platform-admin.businesses.show', $b->public_id) }}" class="action-icon-btn" title="View Business Details">
                        <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                    </a>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="9" style="text-align:center;padding:32px 14px;color:var(--muted)">
                    <b>No businesses found matching your criteria.</b>
                    @if($q || $status)
                        <div style="margin-top:8px">
                            <a href="{{ route('platform-admin.businesses.index') }}" class="btn secondary" style="padding:6px 12px;font-size:12px">Clear Filters</a>
                        </div>
                    @endif
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
    <div class="pagination">{{ $businesses->links() }}</div>
</div>
@endsection
