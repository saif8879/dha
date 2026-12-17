@extends('admin-panel.layout')
@section('title', 'Content Takedowns')
@section('content')
<h1>Content takedowns</h1>
<p>Block a customer file after a valid copyright notice, a court order or unlawful content, as the <a href="{{ route('website.copyright') }}" target="_blank" rel="noopener">Copyright and Content Takedown Policy</a> says. Act within 36 hours of a valid notice. The file leaves public storage, its address shows a notice instead, and the business owner is told. Keep it blocked for {{ $days }} days, or until a court order is dealt with.</p>
@if($errors->any())<p class="error" role="alert">{{ $errors->first() }}</p>@endif
<section class="card">
<h2>Block a file</h2>
<form method="post" action="{{ route('platform-admin.content-takedowns.store') }}">
@csrf
<label>Link or storage path<input class="input" name="link" value="{{ old('link') }}" placeholder="https://dhanode.com/storage/generated-assets/…" required maxlength="1000"></label>
<div class="row2">
<label>Reason<select class="input" name="reason" required>@foreach($reasons as $value => $label)<option value="{{ $value }}" @selected(old('reason') === $value)>{{ $label }}</option>@endforeach</select></label>
<label>Notice reference<input class="input" name="notice_reference" value="{{ old('notice_reference') }}" placeholder="Email subject, date or order number" required maxlength="120"></label>
</div>
<div class="row2">
<label>Sent by (optional)<input class="input" name="complainant" value="{{ old('complainant') }}" maxlength="190"></label>
<label>Notice received on (optional)<input class="input" type="datetime-local" name="notice_received_at" value="{{ old('notice_received_at') }}"></label>
</div>
<label>Note for the team (optional)<textarea class="input" name="note" rows="2" maxlength="2000">{{ old('note') }}</textarea></label>
<button class="btn danger">Block file</button>
</form>
</section>
<section class="card">
<h2>Blocked and restored files</h2>
<div class="table-wrap"><table>
<thead><tr><th>File</th><th>Business</th><th>Reason</th><th>Notice</th><th>Blocked</th><th>Review after</th><th>Status</th><th></th></tr></thead>
<tbody>
@forelse($takedowns as $row)
<tr>
<td><code>{{ $row->path }}</code></td>
<td>{{ $row->business_name ?? 'Not found' }}</td>
<td>{{ $reasons[$row->reason] ?? $row->reason }}</td>
<td>{{ $row->notice_reference }}@if($row->complainant)<br><small>{{ $row->complainant }}</small>@endif</td>
<td>{{ \App\Support\IndiaTime::show($row->blocked_at) }}</td>
<td>{{ \App\Support\IndiaTime::show($row->review_after, '—', 'd M Y') }}</td>
<td>{{ $row->restored_at ? 'Restored '.\App\Support\IndiaTime::show($row->restored_at, '—', 'd M Y') : 'Blocked' }}</td>
<td>@unless($row->restored_at)<form method="post" action="{{ route('platform-admin.content-takedowns.restore', $row->public_id) }}" onsubmit="return confirm('Restore this file? Do this only if no court order arrived, or the user proved their right.');">@csrf<button class="btn secondary">Restore</button></form>@endunless</td>
</tr>
@empty
<tr><td colspan="8">No files have been blocked.</td></tr>
@endforelse
</tbody></table></div>
{{ $takedowns->links() }}
</section>
@endsection
