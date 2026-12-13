@extends('admin-panel.layout')
@section('title', 'Connected WhatsApp')

@section('content')
<style>
.wa-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    flex-wrap: wrap;
    gap: 16px;
    margin-bottom: 20px;
}
.kpi-wa-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 20px;
}
@media (max-width: 900px) {
    .kpi-wa-grid {
        grid-template-columns: 1fr 1fr;
    }
}
@media (max-width: 520px) {
    .kpi-wa-grid {
        grid-template-columns: 1fr;
    }
}
.kpi-wa-card {
    background: #ffffff;
    border: 1px solid var(--line);
    border-radius: 12px;
    padding: 14px 16px;
    box-shadow: 0 3px 12px rgba(15, 23, 42, 0.04);
    transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
}
.kpi-wa-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(15, 23, 42, 0.08);
}
.kpi-wa-card .card-title {
    font-size: 11px;
    font-weight: 700;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: 0.5px;
    margin-bottom: 6px;
}
.kpi-wa-card .card-val {
    font-size: 22px;
    font-weight: 850;
    color: var(--navy);
}

.table-wa th {
    white-space: nowrap;
    background: #f8fafc;
}
.table-wa td {
    vertical-align: middle;
}
.status-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 3px 10px;
    border-radius: 20px;
    font-size: 11px;
    font-weight: 700;
}
.status-connected {
    background: #ecfdf5;
    color: #065f46;
    border: 1px solid #a7f3d0;
}
.status-disconnected {
    background: #fee2e2;
    color: #991b1b;
    border: 1px solid #fecaca;
}
.status-pending {
    background: #fffbeb;
    color: #92400e;
    border: 1px solid #fde68a;
}
.pulse-circle {
    width: 6px;
    height: 6px;
    border-radius: 50%;
}
.pulse-circle.connected {
    background-color: #10b981;
    box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7);
    animation: pulse-dot-green 2s infinite;
}
.pulse-circle.disconnected {
    background-color: #ef4444;
}
@keyframes pulse-dot-green {
    0% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0.7); }
    70% { transform: scale(1); box-shadow: 0 0 0 5px rgba(16, 185, 129, 0); }
    100% { transform: scale(0.95); box-shadow: 0 0 0 0 rgba(16, 185, 129, 0); }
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

<div class="wa-header">
    <div>
        <div style="display:flex; align-items:center; gap:8px; margin-bottom:4px;">
            <a href="{{ route('platform-admin.dashboard') }}" style="color:var(--muted); font-size:12px; font-weight:600;">Dashboard</a>
            <span style="color:var(--muted); font-size:12px;">/</span>
            <span style="color:var(--blue); font-size:12px; font-weight:700;">WhatsApp Accounts</span>
        </div>
        <h1 class="title">Connected WhatsApp Accounts</h1>
        <div class="subtitle">Multi-tenant official WhatsApp Business API phone numbers, health status and messaging volume.</div>
    </div>
</div>

<!-- KPI Stats Grid -->
<div class="kpi-wa-grid">
    <div class="kpi-wa-card" style="border-left: 3px solid #10b981;">
        <div class="card-title">Connected Live</div>
        <div class="card-val" style="color:#059669;">{{ number_format($stats['connected']) }}</div>
    </div>
    <div class="kpi-wa-card" style="border-left: 3px solid var(--blue);">
        <div class="card-title">Total Registered</div>
        <div class="card-val" style="color:var(--blue);">{{ number_format($stats['total']) }}</div>
    </div>
    <div class="kpi-wa-card" style="border-left: 3px solid #ef4444;">
        <div class="card-title">Disconnected / Inactive</div>
        <div class="card-val" style="color:#dc2626;">{{ number_format($stats['disconnected']) }}</div>
    </div>
    <div class="kpi-wa-card" style="border-left: 3px solid #8b5cf6;">
        <div class="card-title">Total Messages</div>
        <div class="card-val" style="color:#7c3aed;">{{ number_format($stats['messages']) }}</div>
    </div>
</div>

<!-- Search & Filters -->
<form class="filter" method="GET" action="{{ route('platform-admin.whatsapp.index') }}">
    <input class="input" name="q" value="{{ $q }}" placeholder="Search phone number, account name, WABA ID, or business...">
    <select name="status" aria-label="Connection status">
        <option value="connected" @selected($status === 'connected')>Connected</option>
    </select>
    <button type="submit" class="btn">Filter</button>
    @if($q || $status)
        <a href="{{ route('platform-admin.whatsapp.index') }}" class="btn secondary">Reset</a>
    @endif
</form>

<!-- WhatsApp Accounts Table View -->
<div class="card table-wrap">
    <table class="table-wa">
        <thead>
            <tr>
                <th>Phone Number & Name</th>
                <th>Tenant / Business</th>
                <th>Branch</th>
                <th>WABA ID</th>
                <th>Connection Status</th>
                <th>Quality Rating</th>
                <th>Messaging Limit</th>
                <th>Contacts</th>
                <th>Messages</th>
                <th>Connected At</th>
                <th style="text-align: right;">Action</th>
            </tr>
        </thead>
        <tbody>
            @forelse($accounts as $acc)
            <tr>
                <!-- Phone Number & Account Name -->
                <td>
                    <a href="{{ route('platform-admin.whatsapp.show', $acc->public_id ?? $acc->id) }}" style="font-weight:700; color:var(--navy); font-size:14px;">
                        {{ $acc->display_phone_number ?: 'WhatsApp Account #' . $acc->id }}
                    </a>
                    @if(!empty($acc->business_account_name))
                        <div style="font-size:11px; color:var(--muted);">{{ $acc->business_account_name }}</div>
                    @endif
                    <div style="font-size:10px; color:#94a3b8;">{{ $acc->public_id }}</div>
                </td>

                <!-- Business -->
                <td>
                    @if(!empty($acc->business_public_id))
                        <a href="{{ route('platform-admin.businesses.show', $acc->business_public_id) }}" style="font-weight:600; color:var(--blue);">
                            {{ $acc->business_name }}
                        </a>
                    @else
                        <span style="color:var(--muted);">N/A</span>
                    @endif
                </td>

                <!-- Branch -->
                <td>
                    @if(!empty($acc->branch_public_id))
                        <a href="{{ route('platform-admin.branches.show', $acc->branch_public_id) }}" style="color:var(--ink);">
                            {{ $acc->branch_name }}
                        </a>
                    @else
                        <span style="color:var(--muted); font-style:italic;">Main</span>
                    @endif
                </td>

                <!-- WABA ID -->
                <td>
                    <code style="font-size:11px; background:#f1f5f9; padding:2px 6px; border-radius:4px;">{{ $acc->waba_id }}</code>
                </td>

                <!-- Connection Status -->
                <td>
                    @php($s = strtolower($acc->connection_status ?? 'disconnected'))
                    <span class="status-pill status-{{ $s }}">
                        <span class="pulse-circle {{ $s === 'connected' ? 'connected' : 'disconnected' }}"></span>
                        {{ ucfirst($s) }}
                    </span>
                </td>

                <!-- Quality Rating -->
                <td>
                    @if(!empty($acc->quality_rating))
                        <span class="badge" style="font-size:10px;">{{ $acc->quality_rating }}</span>
                    @else
                        <span style="color:var(--muted); font-size:11px;">UNKNOWN</span>
                    @endif
                </td>

                <!-- Messaging Limit -->
                <td>
                    <span style="font-size:12px; font-weight:600; color:#334155;">
                        {{ $acc->messaging_limit ?: 'Not recorded' }}
                    </span>
                </td>

                <!-- Contacts -->
                <td>
                    <b>{{ number_format($acc->contacts_count ?? 0) }}</b>
                </td>

                <!-- Messages -->
                <td>
                    <b>{{ number_format($acc->messages_count ?? 0) }}</b>
                </td>

                <!-- Connected At -->
                <td>
                    <div style="font-size:12px; font-weight:600;">
                        {{ $acc->connected_at ? \Carbon\Carbon::parse($acc->connected_at)->format('d M Y') : 'N/A' }}
                    </div>
                    <div style="font-size:10px; color:var(--muted);">
                        {{ $acc->connected_at ? \Carbon\Carbon::parse($acc->connected_at)->diffForHumans() : '' }}
                    </div>
                </td>

                <!-- Actions -->
                <td style="text-align: right;">
                    <a href="{{ route('platform-admin.whatsapp.show', $acc->public_id ?? $acc->id) }}" 
                       class="action-icon-btn view-btn" 
                       title="View Account Details">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                    </a>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="11" style="text-align: center; padding: 40px 20px; color: var(--muted);">
                    <div style="font-size: 15px; font-weight: 700; margin-bottom: 4px;">No WhatsApp accounts found</div>
                    <div style="font-size: 12px;">No accounts matched your search and filter criteria.</div>
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
    <div class="pagination" style="padding: 16px 20px;">
        {{ $accounts->links() }}
    </div>
</div>
@endsection
