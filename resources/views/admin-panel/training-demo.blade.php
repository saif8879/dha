@extends('admin-panel.layout')
@section('title', 'Product Training Slots')
@section('content')
<h1>Group Product Training Slots</h1>
<p>Super Admin controls exactly three daily group-session slots, including weekends. The default schedule is 12:00 PM, 3:00 PM and 6:00 PM IST.</p>
<section class="card">
<form method="post" action="{{ route('platform-admin.training-demo.update') }}">
@csrf
<div class="row2">
@foreach($timings as $i => $timing)
<label>Daily slot {{ $i + 1 }} (IST)<input class="input" type="time" name="times[]" value="{{ old('times.'.$i, $timing->time) }}" required></label>
@endforeach
</div>
<label>Reason for change<input class="input" name="reason" value="{{ old('reason') }}" minlength="10" maxlength="500" required></label>
<p>These are group sessions: multiple users can book the same slot. Timing changes apply only to new bookings.</p>
<button class="btn">Save 3 daily slots</button>
</form>
</section>
<h2>Group Training Requests</h2>
<form class="filter" method="get">
<input class="input" name="search" placeholder="Name, email or mobile" value="{{ request('search') }}" maxlength="100">
<input class="input" type="date" name="date" value="{{ request('date') }}" aria-label="Training date">
<button class="btn">Search</button><a href="{{ route('platform-admin.training-demo.index') }}">Clear</a>
</form>
<div class="card table-wrap"><table><thead><tr><th>Name</th><th>Email</th><th>Mobile</th><th>Slot (IST)</th><th>Status</th><th>Request ID</th></tr></thead><tbody>
@forelse($bookings as $booking)
<tr><td>{{ $booking->name }}</td><td>{{ $booking->email ?: 'Not provided' }}</td><td>{{ $booking->mobile ?: 'Not provided' }}</td><td>{{ \Illuminate\Support\Carbon::parse($booking->scheduled_at, config('app.timezone'))->format('d M Y, h:i A') }}</td><td>{{ ucfirst($booking->status) }}</td><td>{{ $booking->public_id }}</td></tr>
@empty
<tr><td colspan="6">No training requests found.</td></tr>
@endforelse
</tbody></table></div>
{{ $bookings->links() }}
@endsection
