@extends('admin-panel.layout') @section('title',$business->name) @section('content')
<div class="split"><div><h1 class="title">{{ $business->name }}</h1><div class="subtitle">{{ $business->public_id }} · {{ $business->status }}</div></div><form class="right split" method="post" action="{{ route('platform-admin.businesses.status',$business->public_id) }}">@csrf @method('PATCH')<select name="status"><option @selected($business->status==='active')>active</option><option @selected($business->status==='suspended')>suspended</option><option @selected($business->status==='inactive')>inactive</option></select><input class="input" name="confirm_target" placeholder="Type business name" required><input class="input" name="reason" minlength="10" maxlength="500" placeholder="Reason for change" required><button class="btn">Update status</button></form></div>
<div class="grid kpis"><div class="card kpi"><span>Wallet balance</span><b>{{ number_format($wallet->balance??0) }}</b><span>credits</span></div><div class="card kpi"><span>Bought by the business</span><b>{{ number_format($wallet->bought??0) }}</b><span>{{ number_format($wallet->granted??0) }} added without payment</span></div><div class="card kpi"><span>Lifetime consumed</span><b>{{ number_format($wallet->lifetime_consumed??0) }}</b></div><div class="card kpi"><span>Branches</span><b>{{ $branches->count() }}</b></div></div>
<div class="grid row2"><div class="card table-wrap"><b>Branches</b><table><tr><th>Name</th><th>Code</th><th>Status</th></tr>@foreach($branches as $x)<tr><td>{{ $x->name }}</td><td>{{ $x->code }}</td><td><span class="badge {{ $x->status }}">{{ $x->status }}</span></td></tr>@endforeach</table></div><div class="card table-wrap"><b>Members</b><table><tr><th>User</th><th>Role</th><th>Status</th></tr>@foreach($members as $x)<tr><td>{{ $x->name }}<br><small>{{ $x->email }}</small></td><td>{{ $x->role }}</td><td>{{ $x->employment_status }}</td></tr>@endforeach</table></div></div>
<div class="grid row2" id="credits">
    <form class="card" method="post" action="{{ route('platform-admin.businesses.credits.adjust', $business->public_id) }}">
        @csrf
        <input type="hidden" name="idempotency_key" value="{{ (string) \Illuminate\Support\Str::ulid() }}">
        <b>Add or remove credits</b>
        <p class="subtitle">Every change is saved in the wallet history and the audit log with your name and reason.</p>
        <div style="display:grid;gap:10px">
            <label>Action<select class="input" name="action" style="width:100%"><option value="add" @selected(old('action', 'add') === 'add')>Add credits</option><option value="remove" @selected(old('action') === 'remove')>Remove credits</option></select></label>
            <label>Credits<input class="input" style="width:100%" type="number" name="credits" min="0.01" max="1000000" step="0.01" value="{{ old('credits') }}" required></label>
            <label>Reason<input class="input" style="width:100%" name="reason" minlength="10" maxlength="500" value="{{ old('reason') }}" placeholder="At least 10 characters" required></label>
            <button class="btn">Save credit change</button>
        </div>
    </form>
    <div class="card table-wrap"><b>Latest credit history</b><table><tr><th>Date</th><th>Type</th><th>Credits</th><th>Balance</th><th>By</th></tr>@forelse($creditHistory as $t)<tr><td>{{ \Illuminate\Support\Carbon::parse($t->created_at)->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</td><td>{{ \Illuminate\Support\Str::headline($t->transaction_type ?? 'Entry') }}@if($why = data_get(json_decode($t->metadata ?: '{}', true), 'reason'))<br><small>{{ $why }}</small>@endif</td><td>{{ $t->direction === 'credit' ? '+' : '−' }}{{ number_format($t->credits) }}</td><td>{{ number_format($t->balance_after) }}</td><td>{{ $t->actor_name ?? 'System' }}</td></tr>@empty<tr><td colspan="5">No credit activity yet.</td></tr>@endforelse</table></div>
</div>
@php($wb = $broadcast)
<div class="grid row2" id="whatsapp-broadcast">
    <div class="card table-wrap">
        <b>WhatsApp Broadcast</b>
        <p class="subtitle">Sends one message to many customers from the business's WhatsApp account. The service keys stay in the server settings; here you choose which of the server's WhatsApp accounts this business may use.</p>
        <table>
            <tr><td>Reading chats and reports</td><td><span class="badge {{ $wb['can_read'] ? 'active' : 'failed' }}">{{ $wb['can_read'] ? 'key set' : 'no key on server' }}</span></td></tr>
            <tr><td>Sending messages</td><td><span class="badge {{ $wb['can_send'] ? 'active' : 'failed' }}">{{ $wb['can_send'] ? 'key set' : 'no key on server' }}</span></td></tr>
            <tr><td>This business</td><td>@if($wb['single_business'] !== null){{ $wb['single_business_is_this'] ? 'On (server setting)' : 'Off' }}@elseif($wb['integration']?->status === 'active' && $wb['integration']->allowed_waba_ids)<span class="badge active">on</span> {{ implode(', ', $wb['integration']->allowed_waba_ids) }}@else<span class="badge suspended">off</span>@endif</td></tr>
            <tr><td>Delivery updates</td><td>@if($wb['own_secret'])Own signing secret saved @elseif($wb['server_secret'])Server signing secret @else<span class="badge failed">no signing secret</span> delivery updates are refused @endif</td></tr>
        </table>
    </div>
    @if($wb['single_business'] !== null)
        <div class="card"><b>Assign WhatsApp accounts</b><p class="subtitle">The server gives WhatsApp Broadcast to one business only: <strong>{{ $wb['single_business'] }}</strong> (MSGKING_BUSINESS_PUBLIC_ID). To give it to several businesses, clear that server setting; then assign each business its accounts here.</p></div>
    @elseif($wb['server_wabas'] === [])
        <div class="card"><b>Assign WhatsApp accounts</b><p class="subtitle">The server lists no WhatsApp accounts yet. Add their IDs to MSGKING_ALLOWED_WABA_IDS in the server settings, then assign them here.</p></div>
    @else
        <form class="card" method="post" action="{{ route('platform-admin.businesses.whatsapp-broadcast', $business->public_id) }}">
            @csrf
            <b>Assign WhatsApp accounts</b>
            <p class="subtitle">Each account can belong to one business only. Untick every account to turn WhatsApp Broadcast off for this business.</p>
            @php($mine = old('waba_ids', $wb['integration']?->status === 'active' ? ($wb['integration']->allowed_waba_ids ?? []) : []))
            <div style="display:grid;gap:8px;margin:10px 0">
                @foreach($wb['server_wabas'] as $waba)
                    @php($owner = $wb['taken'][$waba] ?? null)
                    <label style="display:flex;gap:8px;align-items:center"><input type="checkbox" name="waba_ids[]" value="{{ $waba }}" @checked(in_array($waba, array_map('strval', (array) $mine), true)) @disabled($owner !== null)> <code>{{ $waba }}</code>@if($owner !== null) <small>used by {{ $owner }}</small>@endif</label>
                @endforeach
            </div>
            <label style="display:block">Delivery update signing secret (optional)<input class="input" style="width:100%" type="password" name="webhook_secret" minlength="16" maxlength="1000" autocomplete="new-password" placeholder="{{ $wb['own_secret'] ? 'Saved. Leave empty to keep it' : ($wb['server_secret'] ? 'Leave empty to use the server secret' : 'At least 16 characters') }}"></label>
            @if($wb['own_secret'])<label style="display:flex;gap:8px;align-items:center;margin-top:6px"><input type="checkbox" name="clear_webhook_secret" value="1"> Remove this business's own secret{{ $wb['server_secret'] ? ' and use the server secret' : '' }}</label>@endif
            <label style="display:block;margin-top:10px">Reason<input class="input" style="width:100%" name="reason" minlength="10" maxlength="500" value="{{ old('reason') }}" placeholder="At least 10 characters" required></label>
            <button class="btn" style="margin-top:10px">Save WhatsApp accounts</button>
        </form>
    @endif
</div>
@php($B = \App\Services\Billing\MonthlyBundle::class)
@php($acct = $bundle['account'])
<div class="grid row2" id="package">
    <div class="card table-wrap">
        <b>Monthly Bundle · {{ $acct->packageName() }}</b>
        <div class="subtitle" style="margin:4px 0 10px">Account of owner #{{ $acct->ownerId }} · {{ count($acct->businessIds) }} business(es) · billed in {{ $acct->currency() }}@if($acct->live()) · cycle ends {{ \App\Support\IndiaTime::show($acct->subscription->current_period_end) }}@endif</div>
        <table><tr><th>Wallet</th><th>Credits</th></tr>
            <tr><td>Included this cycle</td><td>{{ $B::credits($bundle['balance']['included']) }} of {{ $B::credits($bundle['balance']['allowance']) }}</td></tr>
            <tr><td>Bought (carry forward)</td><td>{{ $B::credits($bundle['balance']['purchased']) }}</td></tr>
            <tr><td>Held by running jobs</td><td>{{ $B::credits($bundle['balance']['reserved']) }}</td></tr></table>
        <table style="margin-top:12px"><tr><th>Limit (whole account)</th><th>In use</th><th>Limit</th></tr>
            @foreach($bundle['limits'] as $row)<tr><td>{{ $row['name'] }}</td><td>{{ $B::count($row['used']) }}</td><td>{{ $row['limit'] === null ? 'As agreed' : $B::count($row['limit']) }}@if($row['over']) <span class="badge suspended">over</span>@endif</td></tr>@endforeach
        </table>
        <b style="display:block;margin-top:14px">Limit reviews</b>
        <table><tr><th>What</th><th>Usage / limit</th><th>Status</th><th></th></tr>
            @forelse($bundle['reviews'] as $review)
                <tr><td>{{ str_replace('_', ' ', $review->resource) }}</td><td>{{ $B::count((int) $review->usage_value) }} / {{ $B::count((int) $review->limit_value) }}</td><td>{{ $review->status }}@if($review->note)<br><small>{{ $review->note }}</small>@endif</td>
                    <td>@if($review->status === 'open')<form method="post" action="{{ route('platform-admin.businesses.limit-reviews.resolve', [$business->public_id, $review->id]) }}">@csrf<input class="input" name="note" minlength="5" maxlength="500" placeholder="What was agreed" required><button class="btn">Close</button></form>@endif</td></tr>
            @empty<tr><td colspan="4">No reviews. Accounts above their business or customer-record limit are listed here.</td></tr>@endforelse
        </table>
    </div>
    <form class="card" method="post" action="{{ route('platform-admin.businesses.empire', $business->public_id) }}">
        @csrf
        <b>Start Empire from an agreed quote</b>
        <p class="subtitle">Empire is never sold online. Enter what sales agreed with the customer; it applies to the whole account.</p>
        @php($q = $acct->planCode === 'empire' ? $acct->quote() : [])
        <div style="display:grid;gap:10px;grid-template-columns:repeat(2,minmax(0,1fr))">
            <label>Quote reference<input class="input" style="width:100%" name="quote_reference" maxlength="80" value="{{ old('quote_reference', $q['reference'] ?? '') }}" required></label>
            <label>Currency<select class="input" name="currency" style="width:100%">@foreach(['INR','USD'] as $c)<option @selected(old('currency', $q['currency'] ?? 'INR') === $c)>{{ $c }}</option>@endforeach</select></label>
            <label>Monthly price<input class="input" style="width:100%" type="number" step="0.01" min="0" name="price" value="{{ old('price', isset($q['price_minor']) ? $q['price_minor'] / 100 : '') }}" required></label>
            <label>Included credits<input class="input" style="width:100%" type="number" step="0.01" min="0" name="included_credits" value="{{ old('included_credits', $q['included_credits'] ?? '') }}" required></label>
            @foreach(['users' => 'Users', 'whatsapp_numbers' => 'WhatsApp numbers', 'businesses' => 'Businesses', 'branches' => 'Branches', 'customer_records' => 'Customer records'] as $key => $label)
                <label>{{ $label }}<input class="input" style="width:100%" type="number" min="0" step="1" name="{{ $key }}" value="{{ old($key, $q['limits'][$key] ?? '') }}" required></label>
            @endforeach
            <label>Team access<select class="input" name="team_access" style="width:100%">@foreach(['assigned_leads','manager_view','owner_overview'] as $v)<option value="{{ $v }}" @selected(old('team_access', $q['team_access'] ?? 'owner_overview') === $v)>{{ $B::label('team_access', $v) }}</option>@endforeach</select></label>
            <label>Support<select class="input" name="support" style="width:100%">@foreach(['email','chat_and_email','priority'] as $v)<option value="{{ $v }}" @selected(old('support', $q['support'] ?? 'priority') === $v)>{{ $B::label('support', $v) }}</option>@endforeach</select></label>
        </div>
        <label style="display:block;margin-top:10px">Reason<input class="input" style="width:100%" name="reason" minlength="10" maxlength="500" placeholder="At least 10 characters" required></label>
        <button class="btn" style="margin-top:10px">Start Empire</button>
    </form>
</div>
@endsection
