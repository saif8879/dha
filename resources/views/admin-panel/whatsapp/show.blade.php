@extends('admin-panel.layout')
@section('title', 'WhatsApp - ' . ($account->display_phone_number ?: $account->public_id))

@section('content')
<style>
.wa-show-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    flex-wrap: wrap;
    gap: 16px;
    margin-bottom: 22px;
}
.breadcrumbs {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 12px;
    font-weight: 600;
    color: var(--muted);
    margin-bottom: 6px;
}
.breadcrumbs a {
    color: var(--muted);
    text-decoration: none;
    transition: color 0.15s;
}
.breadcrumbs a:hover {
    color: var(--blue);
}
.cool-card {
    background: #ffffff;
    border: 1px solid #e3eaf4;
    border-radius: 16px;
    padding: 20px;
    box-shadow: 0 4px 20px -2px rgba(15, 23, 42, 0.05);
    transition: all 0.28s cubic-bezier(0.16, 1, 0.3, 1);
}
.cool-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 26px -4px rgba(22, 119, 255, 0.08);
}
.section-title {
    font-size: 15px;
    font-weight: 800;
    color: var(--navy);
    margin: 0 0 16px 0;
    display: flex;
    align-items: center;
    gap: 8px;
}
.meta-table {
    width: 100%;
    border-collapse: collapse;
}
.meta-table tr:hover td, .meta-table tr:hover th {
    background: #f8fbff;
}
.meta-table th {
    width: 36%;
    font-size: 12px;
    color: var(--muted);
    padding: 10px 8px;
    border-bottom: 1px solid #edf2f7;
    font-weight: 600;
    text-align: left;
}
.meta-table td {
    padding: 10px 8px;
    border-bottom: 1px solid #edf2f7;
    font-size: 13px;
    color: var(--ink);
}
.grid-2 {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 20px;
    margin-bottom: 20px;
}
@media (max-width: 900px) {
    .grid-2 {
        grid-template-columns: 1fr;
    }
}
.kpis-wa-summary {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 14px;
    margin-bottom: 20px;
}
@media (max-width: 900px) {
    .kpis-wa-summary {
        grid-template-columns: 1fr 1fr;
    }
}
</style>

<div class="wa-show-header">
    <div>
        <div class="breadcrumbs">
            <a href="{{ route('platform-admin.dashboard') }}">Dashboard</a>
            <span>/</span>
            <a href="{{ route('platform-admin.whatsapp.index') }}">WhatsApp Accounts</a>
            <span>/</span>
            <span style="color:var(--blue);">{{ $account->public_id }}</span>
        </div>
        <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
            <h1 class="title" style="margin:0;">{{ $account->display_phone_number ?: 'WhatsApp Account' }}</h1>
            @if(!empty($account->business_account_name))
                <span style="font-size:15px; color:var(--muted); font-weight:600;">({{ $account->business_account_name }})</span>
            @endif
            <span class="badge {{ $account->connection_status === 'connected' ? 'active' : 'failed' }}">
                {{ ucfirst($account->connection_status) }}
            </span>
            <span class="badge" style="background:#edf2f7; color:#4a5568;">
                {{ $account->provider }}
            </span>
        </div>
        <div class="subtitle">Public ID: <b>{{ $account->public_id }}</b> &bull; Connected {{ $account->connected_at ? \Carbon\Carbon::parse($account->connected_at)->diffForHumans() : 'N/A' }}</div>
    </div>
    <div>
        <a href="{{ route('platform-admin.whatsapp.index') }}" class="btn secondary" style="font-size:13px;">
            &larr; Back to Accounts List
        </a>
    </div>
</div>

<!-- KPI Summary Cards -->
<div class="kpis-wa-summary">
    <div class="card kpi" style="border-top: 3px solid #10b981;">
        <span>Total Contacts</span>
        <b style="color:#059669;">{{ number_format($contactsCount) }}</b>
        <span>synced address book</span>
    </div>
    <div class="card kpi" style="border-top: 3px solid var(--blue);">
        <span>Conversations</span>
        <b style="color:var(--blue);">{{ number_format($conversationsCount) }}</b>
        <span>chat threads</span>
    </div>
    <div class="card kpi" style="border-top: 3px solid #8b5cf6;">
        <span>Messages Volume</span>
        <b style="color:#7c3aed;">{{ number_format($messagesCount) }}</b>
        <span>inbound & outbound</span>
    </div>
    <div class="card kpi" style="border-top: 3px solid #f59e0b;">
        <span>Message Templates</span>
        <b style="color:#d97706;">{{ number_format($templatesCount) }}</b>
        <span>approved templates</span>
    </div>
</div>

<!-- Account Information Grid -->
<div class="grid-2">
    <!-- Meta API Credentials & Health -->
    <div class="cool-card">
        <h3 class="section-title">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"></path></svg>
            WhatsApp Cloud API Technical Config
        </h3>
        <table class="meta-table">
            <tr>
                <th>WABA ID:</th>
                <td><code>{{ $account->waba_id }}</code></td>
            </tr>
            <tr>
                <th>Phone Number ID:</th>
                <td><code>{{ $account->phone_number_id }}</code></td>
            </tr>
            <tr>
                <th>Display Number:</th>
                <td><b>{{ $account->display_phone_number }}</b></td>
            </tr>
            <tr>
                <th>Quality Rating:</th>
                <td>@if($account->quality_rating)<span class="badge active">{{ $account->quality_rating }}</span>@else Not recorded @endif</td>
            </tr>
            <tr>
                <th>Messaging Limit:</th>
                <td><b>{{ $account->messaging_limit ?: 'Not recorded' }}</b></td>
            </tr>
            <tr>
                <th>Token Status:</th>
                <td>{{ $account->token_expires_at ? 'Expires ' . \Carbon\Carbon::parse($account->token_expires_at)->format('d M Y') : 'No end date saved' }}</td>
            </tr>
        </table>
    </div>

    <!-- Tenant & Assignment -->
    <div class="cool-card">
        <h3 class="section-title">
            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="4" y="2" width="16" height="20" rx="2"></rect><path d="M9 22v-4h6v4"></path></svg>
            Tenant & Branch Assignment
        </h3>
        <table class="meta-table">
            <tr>
                <th>Business:</th>
                <td>
                    @if(!empty($account->business_public_id))
                        <a href="{{ route('platform-admin.businesses.show', $account->business_public_id) }}" style="font-weight:700; color:var(--blue);">
                            {{ $account->business_name }} &rarr;
                        </a>
                        <div style="font-size:11px; color:var(--muted);">ID: {{ $account->business_public_id }}</div>
                    @else
                        <b>{{ $account->business_name ?? 'N/A' }}</b>
                    @endif
                </td>
            </tr>
            <tr>
                <th>Branch:</th>
                <td>
                    @if(!empty($account->branch_public_id))
                        <a href="{{ route('platform-admin.branches.show', $account->branch_public_id) }}" style="color:var(--ink); font-weight:600;">
                            {{ $account->branch_name }}
                        </a>
                        <div style="font-size:11px; color:var(--muted);">Code: {{ $account->branch_code ?? 'N/A' }}</div>
                    @else
                        <span style="color:var(--muted);">Main Branch (All)</span>
                    @endif
                </td>
            </tr>
            <tr>
                <th>Connected By:</th>
                <td>
                    @if(!empty($account->connected_user_name))
                        <b>{{ $account->connected_user_name }}</b>
                        <div style="font-size:11px; color:var(--muted);">{{ $account->connected_user_email }}</div>
                    @else
                        <span style="color:var(--muted); font-style:italic;">Platform Admin</span>
                    @endif
                </td>
            </tr>
            <tr>
                <th>Connected At:</th>
                <td>{{ $account->connected_at ? \Carbon\Carbon::parse($account->connected_at)->format('d M Y, h:i A') : 'N/A' }}</td>
            </tr>
            <tr>
                <th>Last Synced:</th>
                <td>{{ \Carbon\Carbon::parse($account->updated_at)->diffForHumans() }}</td>
            </tr>
        </table>
    </div>
</div>

<!-- Recent Messages Activity -->
@if($recentMessages->isNotEmpty())
<div class="cool-card" style="margin-bottom:20px;">
    <h3 class="section-title">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path></svg>
        Recent Messaging Activity
    </h3>
    <table class="meta-table">
        <tr>
            <th>Direction</th>
            <th>Type</th>
            <th>Message Body Preview</th>
            <th>Status</th>
            <th>Sent At</th>
        </tr>
        @foreach($recentMessages as $msg)
        <tr>
            <td>
                <span class="badge" style="font-size:10px; background:{{ $msg->direction === 'outbound' ? '#e0f2fe' : '#f0fdf4' }}; color:{{ $msg->direction === 'outbound' ? '#0369a1' : '#15803d' }};">
                    {{ strtoupper($msg->direction) }}
                </span>
            </td>
            <td>{{ $msg->message_type }}</td>
            <td><div style="max-width:300px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;">{{ $msg->text_body ?: ($msg->template_name ?: 'Media asset') }}</div></td>
            <td><span class="badge {{ $msg->status }}">{{ $msg->status }}</span></td>
            <td>{{ $msg->sent_at ? \Carbon\Carbon::parse($msg->sent_at)->diffForHumans() : 'Pending' }}</td>
        </tr>
        @endforeach
    </table>
</div>
@endif

<!-- Recent Webhook Events -->
@if($recentEvents->isNotEmpty())
<div class="cool-card" style="margin-bottom:20px;">
    <h3 class="section-title">
        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"></polygon></svg>
        Recent Webhook Events
    </h3>
    <table class="meta-table">
        <tr>
            <th>Event ID</th>
            <th>Event Type</th>
            <th>Status</th>
            <th>Received At</th>
        </tr>
        @foreach($recentEvents as $ev)
        <tr>
            <td><code>{{ $ev->event_id }}</code></td>
            <td><b>{{ $ev->event_type }}</b></td>
            <td><span class="badge {{ $ev->processing_status ?? 'completed' }}">{{ $ev->processing_status ?? 'processed' }}</span></td>
            <td>{{ \Carbon\Carbon::parse($ev->created_at)->diffForHumans() }}</td>
        </tr>
        @endforeach
    </table>
</div>
@endif
@endsection
