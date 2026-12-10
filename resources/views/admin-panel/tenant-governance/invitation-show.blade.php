@extends('admin-panel.layout')
@section('title', 'Invitation Details')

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
    background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
    color: #ffffff;
    font-size: 22px;
    font-weight: 850;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 4px 12px rgba(245, 158, 11, 0.3);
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
    <a href="{{ route('platform-admin.invitations.index') }}" class="btn secondary" style="padding:6px 12px; font-size:12px; display:inline-flex; align-items:center; gap:6px;">
        &larr; Back to Staff Invitations
    </a>
    <span style="color:var(--muted); font-size:13px;">/</span>
    <span style="font-size:13px; font-weight:700; color:var(--navy);">Invitation Details</span>
</div>

@php
    $isExpired = empty($invitation->accepted_at) && !empty($invitation->expires_at) && now()->greaterThan($invitation->expires_at);
    $isAccepted = !empty($invitation->accepted_at);
    $computedStatus = $isAccepted ? 'accepted' : ($isExpired ? 'expired' : $invitation->status);
@endphp

<!-- Profile Banner -->
<div class="profile-card">
    <div style="display:flex; align-items:center; gap:16px;">
        <div class="profile-avatar">
            {{ strtoupper(substr($invitation->name ?? ($invitation->email ?? 'I'), 0, 1)) }}
        </div>
        <div>
            <div style="display:flex; align-items:center; gap:8px;">
                <h2 style="margin:0; font-size:20px; font-weight:850; color:var(--navy);">{{ $invitation->name ?? 'Invited Colleague' }}</h2>
                @if(!empty($invitation->designation))
                <span style="background:#eef2ff; color:#4338ca; border:1px solid #c7d2fe; font-size:10px; font-weight:750; padding:2px 7px; border-radius:4px;">{{ $invitation->designation }}</span>
                @endif
            </div>
            <div style="color:var(--muted); font-size:13px; margin-top:3px;">
                {{ $invitation->email }} &bull; {{ $invitation->mobile ?? 'No phone specified' }}
            </div>
        </div>
    </div>
    <div>
        <span class="badge {{ $computedStatus === 'accepted' ? 'active' : ($computedStatus === 'pending' ? '' : 'failed') }}" style="font-size:12px; padding:6px 14px; text-transform:capitalize;">
            {{ $computedStatus }}
        </span>
    </div>
</div>

<div class="detail-grid">
    <!-- Left Column: Business & Invitation Lifecycle -->
    <div style="display:flex; flex-direction:column; gap:16px;">
        <!-- Organization & Role -->
        <div class="card">
            <h3 style="margin:0 0 14px; font-size:15px; font-weight:800; color:var(--navy);">Tenant Organization & Assigned Role</h3>
            <div class="info-row">
                <span class="info-label">Tenant Business</span>
                <span class="info-val">
                    <a href="{{ route('platform-admin.businesses.show', $invitation->business_public_id) }}" style="color:var(--blue); text-decoration:none;">
                        {{ $invitation->business_name }} &rarr;
                    </a>
                </span>
            </div>
            <div class="info-row">
                <span class="info-label">Business ID</span>
                <span class="info-val" style="font-family:monospace;">#{{ $invitation->business_public_id }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Assigned Role</span>
                <span class="info-val" style="color:#4338ca; font-weight:800;">{{ $invitation->role_name ?? 'Staff' }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Role Scope</span>
                <span class="info-val">{{ ucfirst($invitation->role_scope ?? 'business') }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Invitation Public ID</span>
                <span class="info-val" style="font-family:monospace;">{{ $invitation->public_id }}</span>
            </div>
        </div>

        <!-- Assigned Branches -->
        <div class="card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px;">
                <h3 style="margin:0; font-size:15px; font-weight:800; color:var(--navy);">Assigned Branches ({{ count($branches) }})</h3>
                <span style="font-size:11px; color:var(--muted);">Branch scopes granted upon acceptance</span>
            </div>
            @if(count($branches) > 0)
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>Branch Name</th>
                            <th>City</th>
                            <th>Status</th>
                            <th>Branch ID</th>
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
                            <td style="font-family:monospace; font-size:11px;">#{{ $b->public_id }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @else
            <div style="padding:20px; text-align:center; color:var(--muted); font-size:13px;">
                All branch access granted or organization-wide scope.
            </div>
            @endif
        </div>
    </div>

    <!-- Right Column: Lifecycle & Token Details -->
    <div style="display:flex; flex-direction:column; gap:16px;">
        <div class="card">
            <h3 style="margin:0 0 14px; font-size:15px; font-weight:800; color:var(--navy);">Invitation Lifecycle</h3>
            <div class="info-row">
                <span class="info-label">Invited By</span>
                <span class="info-val">{{ $invitation->inviter_name ?? 'System Administrator' }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Inviter Email</span>
                <span class="info-val">{{ $invitation->inviter_email ?? 'N/A' }}</span>
            </div>
            <div class="info-row">
                <span class="info-label">Sent At</span>
                <span class="info-val">
                    {{ !empty($invitation->created_at) ? \Carbon\Carbon::parse($invitation->created_at)->format('d M Y, h:i A') : 'N/A' }}
                </span>
            </div>
            <div class="info-row">
                <span class="info-label">Expires At</span>
                <span class="info-val">
                    @if(!empty($invitation->expires_at))
                    <span style="color: {{ $isExpired ? '#b91c1c' : '#b45309' }};">
                        {{ \Carbon\Carbon::parse($invitation->expires_at)->format('d M Y, h:i A') }}
                    </span>
                    @else
                    Never
                    @endif
                </span>
            </div>
            <div class="info-row">
                <span class="info-label">Accepted At</span>
                <span class="info-val">
                    @if($isAccepted)
                    <span style="color:#047857;">{{ \Carbon\Carbon::parse($invitation->accepted_at)->format('d M Y, h:i A') }}</span>
                    @else
                    <span style="color:#94a3b8;">Pending Acceptance</span>
                    @endif
                </span>
            </div>
        </div>

        <div class="card">
            <h3 style="margin:0 0 12px; font-size:14px; font-weight:800; color:var(--navy);">Quick Navigation</h3>
            <div style="display:flex; flex-direction:column; gap:8px;">
                <a href="{{ route('platform-admin.businesses.show', $invitation->business_public_id) }}" class="btn secondary" style="text-align:center; font-size:12px;">
                    View Business Governance &rarr;
                </a>
                <a href="{{ route('platform-admin.invitations.index') }}" class="btn secondary" style="text-align:center; font-size:12px;">
                    Back to All Invitations &rarr;
                </a>
            </div>
        </div>
    </div>
</div>
@endsection
