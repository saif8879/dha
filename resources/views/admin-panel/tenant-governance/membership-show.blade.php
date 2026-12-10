@extends('admin-panel.layout')
@section('title', 'Membership Details')

@section('content')
<style>
.detail-grid {
    display: grid;
    grid-template-columns: 2fr 1fr;
    gap: 16px;
    margin-top: 16px;
}
@media (max-width: 900px) {
    .detail-grid {
        grid-template-columns: 1fr;
    }
}
.profile-card {
    background: #ffffff;
    border: 1px solid var(--line);
    border-radius: 16px;
    padding: 22px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 16px;
    box-shadow: 0 4px 18px rgba(15, 23, 42, 0.05);
}
.profile-avatar {
    width: 54px;
    height: 54px;
    border-radius: 14px;
    background: linear-gradient(135deg, #6366f1 0%, #8b5cf6 100%);
    color: #ffffff;
    font-size: 22px;
    font-weight: 850;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
}
.info-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 10px 0;
    border-bottom: 1px solid #f1f5f9;
    font-size: 13px;
}
.info-row:last-child {
    border-bottom: 0;
}
.info-label {
    color: var(--muted);
    font-weight: 600;
}
.info-val {
    color: var(--navy);
    font-weight: 750;
    text-align: right;
}
</style>

<div style="display:flex; align-items:center; gap:8px; margin-bottom:12px;">
    <a href="{{ route('platform-admin.memberships.index') }}" class="btn secondary" style="padding:6px 12px; font-size:12px; display:inline-flex; align-items:center; gap:6px;">
        &larr; Back to Memberships
    </a>
    <span style="color:var(--muted); font-size:13px;">/</span>
    <span style="font-size:13px; font-weight:700; color:var(--navy);">Member Details</span>
</div>

<!-- Profile Banner -->
<div class="profile-card">
    <div style="display:flex; align-items:center; gap:16px;">
        <div class="profile-avatar">
            {{ strtoupper(substr($membership->user_name ?? 'U', 0, 1)) }}
        </div>
        <div>
            <div style="display:flex; align-items:center; gap:8px;">
                <h2 style="margin:0; font-size:20px; font-weight:850; color:var(--navy);">{{ $membership->user_name }}</h2>
                @if($membership->is_primary)
                <span style="background:#fef3c7; color:#b45309; border:1px solid #fde68a; font-size:10px; font-weight:800; padding:2px 7px; border-radius:4px; text-transform:uppercase;">Primary Owner</span>
                @endif
            </div>
            <div style="color:var(--muted); font-size:13px; margin-top:3px;">
                {{ $membership->user_email }} &bull; {{ $membership->user_mobile ?? 'No phone' }}
            </div>
        </div>
    </div>
    <div>
        <span class="badge {{ $membership->employment_status === 'active' ? 'active' : 'suspended' }}" style="font-size:12px; padding:6px 14px;">
            {{ ucfirst($membership->employment_status) }}
        </span>
    </div>
</div>

<div class="detail-grid">
    <!-- Left Column: Tenant & Branches -->
    <div style="display:flex; flex-direction:column; gap:16px;">
        <!-- Business Card -->
        <div class="card">
            <h3 style="margin:0 0 14px; font-size:15px; font-weight:800; color:var(--navy);">Tenant Organization</h3>
            <div class="info-row">
                <span class="info-label">Business Name</span>
                <span class="info-val">
                    <a href="{{ route('platform-admin.businesses.show', $membership->business_public_id) }}" style="color:var(--blue); text-decoration:none;">
                        {{ $membership->business_name }} &rarr;
                    </a>
                </span>
            </div>
            <div class="info-row">
                <span class="info-label">Business ID</span>
                <span class="info-val" style="font-family:monospace;">#{{ $membership->business_public_id }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Business Status</span>
                <span class="info-val"><span class="badge {{ $membership->business_status }}">{{ $membership->business_status }}</span></span>
            </div>
            <div class="info-row">
                <span class="info-label">Assigned Role</span>
                <span class="info-val" style="color:#4338ca; font-weight:800;">{{ $membership->role_name ?? 'Staff Member' }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Role Scope</span>
                <span class="info-val">{{ ucfirst($membership->role_scope ?? 'business') }}</span>
            </div>
        </div>

        <!-- Assigned Branches -->
        <div class="card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                <h3 style="margin:0; font-size:15px; font-weight:800; color:var(--navy);">Assigned Branches ({{ count($branches) }})</h3>
                <span style="font-size:11px; color:var(--muted);">Locations this member can access</span>
            </div>
            @if(count($branches) > 0)
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Branch</th>
                            <th>City / Location</th>
                            <th>Status</th>
                            <th>Assigned At</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($branches as $b)
                        <tr>
                            <td>
                                <a href="{{ route('platform-admin.branches.show', $b->public_id ?? $b->id) }}" style="font-weight:750; color:var(--navy); text-decoration:none;">
                                    {{ $b->name }}
                                </a>
                            </td>
                            <td>{{ $b->city ?? 'N/A' }}</td>
                            <td><span class="badge {{ $b->status }}">{{ $b->status }}</span></td>
                            <td>{{ !empty($b->assigned_at) ? \Carbon\Carbon::parse($b->assigned_at)->format('d M Y') : 'N/A' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
            <div style="padding:20px; text-align:center; color:var(--muted); font-size:13px;">
                This member has organization-wide access or no specific branch restrictions.
            </div>
            @endif
        </div>
    </div>

    <!-- Right Column: Timeline & User Meta -->
    <div style="display:flex; flex-direction:column; gap:16px;">
        <div class="card">
            <h3 style="margin:0 0 14px; font-size:15px; font-weight:800; color:var(--navy);">Membership Timeline</h3>
            <div class="info-row">
                <span class="info-label">Joined Organization</span>
                <span class="info-val">
                    {{ !empty($membership->joined_at) ? \Carbon\Carbon::parse($membership->joined_at)->format('d M Y, h:i A') : 'N/A' }}
                </span>
            </div>
            <div class="info-row">
                <span class="info-label">Record Created</span>
                <span class="info-val">
                    {{ !empty($membership->created_at) ? \Carbon\Carbon::parse($membership->created_at)->format('d M Y, h:i A') : 'N/A' }}
                </span>
            </div>
            @if(!empty($membership->creator_name))
            <div class="info-row">
                <span class="info-label">Added By</span>
                <span class="info-val">{{ $membership->creator_name }}</span>
            </div>
            @endif
            <div class="info-row">
                <span class="info-label">Platform Role</span>
                <span class="info-val">{{ ucfirst($membership->platform_role ?? 'tenant_user') }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">User Account Status</span>
                <span class="info-val"><span class="badge {{ $membership->user_status }}">{{ $membership->user_status }}</span></span>
            </div>
        </div>

        <div class="card">
            <h3 style="margin:0 0 12px; font-size:14px; font-weight:800; color:var(--navy);">Quick Navigation</h3>
            <div style="display:flex; flex-direction:column; gap:8px;">
                <a href="{{ route('platform-admin.users.show', $membership->user_public_id ?? $membership->user_id) }}" class="btn secondary" style="text-align:center; font-size:12px;">
                    View User Account Profile &rarr;
                </a>
                <a href="{{ route('platform-admin.businesses.show', $membership->business_public_id) }}" class="btn secondary" style="text-align:center; font-size:12px;">
                    View Business Governance &rarr;
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
