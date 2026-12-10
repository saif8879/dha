@extends('admin-panel.layout') 
@section('title', $u->name . ' - User Profile') 
@section('content')
<div class="split" style="margin-bottom:16px">
    <div>
        <div style="font-size:12px;color:var(--muted);margin-bottom:4px">
            <a href="{{ route('platform-admin.users.index') }}" style="color:var(--blue)">Users & Access</a> / 
            <span>{{ $u->name }}</span>
        </div>
        <div style="display:flex;align-items:center;gap:10px">
            <h1 class="title" style="margin:0">{{ $u->name }}</h1>
            <span class="badge {{ $u->status === 'active' ? 'active' : 'suspended' }}">
                {{ ucfirst($u->status) }}
            </span>
            <span class="badge" style="background:#f1f5f9;color:#334155">
                {{ ucfirst($u->platform_role) }}
            </span>
        </div>
        <div class="subtitle" style="margin-top:4px">
            Public ID: <code>{{ $u->public_id }}</code> &bull; Email: <b>{{ $u->email }}</b>
        </div>
    </div>
    <div class="right split">
        <a href="{{ url()->previous() ?? route('platform-admin.users.index') }}" class="btn secondary">&larr; Back</a>
        <a href="{{ route('platform-admin.users.index') }}" class="btn secondary">All Users</a>
    </div>
</div>

<div class="grid kpis" style="grid-template-columns: repeat(auto-fit, minmax(210px, 1fr)); margin-bottom: 20px;">
    <div class="card kpi">
        <span>Business Memberships</span>
        <b style="font-size:28px;color:var(--navy)">{{ $memberships->count() }}</b>
        <span>active tenant affiliations</span>
    </div>
    <div class="card kpi">
        <span>Assigned Branches</span>
        <b style="font-size:28px;color:var(--blue)">{{ $branches->count() }}</b>
        <span>operational locations</span>
    </div>
    <div class="card kpi">
        <span>Platform Role</span>
        <b style="font-size:20px;margin-top:6px">{{ ucfirst($u->platform_role) }}</b>
        <span>System Access Level</span>
    </div>
    <div class="card kpi">
        <span>Account Created</span>
        <b style="font-size:18px;margin-top:6px">{{ \Carbon\Carbon::parse($u->created_at)->format('d M Y') }}</b>
        <span>Last login: {{ $u->last_login_at ?? 'Never' }}</span>
    </div>
</div>

<div class="grid row2" style="margin-bottom:20px">
    <div class="card">
        <h3 style="margin-top:0;margin-bottom:12px;font-size:16px;color:var(--navy)">Account Information</h3>
        <table style="width:100%">
            <tr>
                <td style="width:140px;color:var(--muted);font-weight:600">Full Name</td>
                <td><b>{{ $u->name }}</b></td>
            </tr>
            <tr>
                <td style="color:var(--muted);font-weight:600">Email Address</td>
                <td>{{ $u->email }}</td>
            </tr>
            <tr>
                <td style="color:var(--muted);font-weight:600">Mobile Number</td>
                <td>{{ $u->mobile ? ($u->mobile_country_code ? $u->mobile_country_code.' ' : '').$u->mobile : '—' }}</td>
            </tr>
            <tr>
                <td style="color:var(--muted);font-weight:600">Public ID</td>
                <td><code>{{ $u->public_id }}</code></td>
            </tr>
            <tr>
                <td style="color:var(--muted);font-weight:600">Status</td>
                <td><span class="badge {{ $u->status === 'active' ? 'active' : 'suspended' }}">{{ ucfirst($u->status) }}</span></td>
            </tr>
            <tr>
                <td style="color:var(--muted);font-weight:600">Registered On</td>
                <td>{{ \Carbon\Carbon::parse($u->created_at)->format('d M Y, h:i A') }}</td>
            </tr>
        </table>

        @if($u->id !== auth()->id())
        <div style="margin-top:16px;padding-top:14px;border-top:1px solid var(--line)">
            <h4 style="margin:0 0 10px;font-size:13px;color:var(--navy)">Update User Status</h4>
            <form method="post" action="{{ route('platform-admin.users.status', $u->public_id) }}" style="display:flex;gap:8px;flex-wrap:wrap">
                @csrf 
                @method('PATCH')
                <select name="status" class="input" style="min-width:110px">
                    <option value="active" @selected($u->status==='active')>Active</option>
                    <option value="suspended" @selected($u->status==='suspended')>Suspended</option>
                    <option value="inactive" @selected($u->status==='inactive')>Inactive</option>
                    <option value="pending" @selected($u->status==='pending')>Pending</option>
                </select>
                <input class="input" name="confirm_target" placeholder="Type user email to confirm" required style="flex:1;min-width:200px">
                <input class="input" name="reason" minlength="10" maxlength="500" placeholder="Reason for change" required style="flex:1;min-width:180px">
                <button class="btn">Update Status</button>
            </form>
        </div>
        @endif
    </div>

    <div class="card">
        <h3 style="margin-top:0;margin-bottom:12px;font-size:16px;color:var(--navy)">Branch Assignments</h3>
        @if($branches->isEmpty())
            <div style="padding:20px;text-align:center;color:var(--muted)">
                <div style="font-size:22px;margin-bottom:4px">🏢</div>
                No branches currently assigned to this user.
            </div>
        @else
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Branch</th>
                            <th>Business</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($branches as $br)
                        <tr>
                            <td>
                                <b><a href="{{ route('platform-admin.branches.show', $br->branch_public_id) }}" style="color:var(--blue)">{{ $br->branch_name }}</a></b>
                                <br><small style="color:var(--muted)">Code: {{ $br->branch_code }}</small>
                            </td>
                            <td>
                                <span style="font-size:12px">{{ $br->business_name }}</span>
                            </td>
                            <td style="text-align:right">
                                <a href="{{ route('platform-admin.branches.show', $br->branch_public_id) }}" class="action-icon-btn" title="View Branch Details">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                        <circle cx="12" cy="12" r="3"></circle>
                                    </svg>
                                </a>
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

<div class="card">
    <h3 style="margin-top:0;margin-bottom:12px;font-size:16px;color:var(--navy)">Business Tenant Affiliations</h3>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Business Name</th>
                    <th>Role in Business</th>
                    <th>Employment Status</th>
                    <th>Primary Organization</th>
                    <th>Joined Date</th>
                    <th style="text-align:right">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($memberships as $m)
                <tr>
                    <td>
                        <b><a href="{{ route('platform-admin.businesses.show', $m->business_public_id) }}" style="color:var(--blue)">{{ $m->business_name }}</a></b>
                        <div style="font-size:11px;color:var(--muted)">ID: <code>{{ $m->business_public_id }}</code></div>
                    </td>
                    <td>
                        <span class="badge" style="background:#e0efff;color:var(--blue);font-weight:700">
                            {{ $m->role_name ?? 'Member' }}
                        </span>
                    </td>
                    <td>
                        <span class="badge {{ $m->employment_status === 'active' ? 'active' : 'suspended' }}">
                            {{ ucfirst($m->employment_status) }}
                        </span>
                    </td>
                    <td>
                        @if($m->is_primary)
                            <span class="badge" style="background:#dcfce7;color:#08784f;font-weight:700">★ Primary</span>
                        @else
                            <span style="color:var(--muted);font-size:12px">—</span>
                        @endif
                    </td>
                    <td style="font-size:12px;color:var(--muted)">
                        {{ $m->joined_at ? \Carbon\Carbon::parse($m->joined_at)->format('d M Y') : '—' }}
                    </td>
                    <td style="text-align:right">
                        <a href="{{ route('platform-admin.businesses.show', $m->business_public_id) }}" class="action-icon-btn" title="View Business Details">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </a>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" style="text-align:center;padding:24px;color:var(--muted)">
                        This user is not affiliated with any tenant business.
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
