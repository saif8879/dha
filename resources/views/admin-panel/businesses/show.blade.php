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
            <label>Credits<input class="input" style="width:100%" type="number" name="credits" min="1" max="1000000" step="1" value="{{ old('credits') }}" required></label>
            <label>Reason<input class="input" style="width:100%" name="reason" minlength="10" maxlength="500" value="{{ old('reason') }}" placeholder="At least 10 characters" required></label>
            <button class="btn">Save credit change</button>
        </div>
    </form>
    <div class="card table-wrap"><b>Latest credit history</b><table><tr><th>Date</th><th>Type</th><th>Credits</th><th>Balance</th><th>By</th></tr>@forelse($creditHistory as $t)<tr><td>{{ \Illuminate\Support\Carbon::parse($t->created_at)->timezone('Asia/Kolkata')->format('d M Y, h:i A') }}</td><td>{{ \Illuminate\Support\Str::headline($t->transaction_type ?? 'Entry') }}@if($why = data_get(json_decode($t->metadata ?: '{}', true), 'reason'))<br><small>{{ $why }}</small>@endif</td><td>{{ $t->direction === 'credit' ? '+' : '−' }}{{ number_format($t->credits) }}</td><td>{{ number_format($t->balance_after) }}</td><td>{{ $t->actor_name ?? 'System' }}</td></tr>@empty<tr><td colspan="5">No credit activity yet.</td></tr>@endforelse</table></div>
</div>
@endsection
