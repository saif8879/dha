@extends('admin-panel.layout')
@section('title','Authentication Security')
@section('content')
<h1 class="title">Authentication & Session Security</h1><p class="subtitle">Operational health without OTP values or provider credentials.</p>
<div class="grid kpis">@foreach($metrics as $label=>$value)<div class="card kpi"><span>{{ str_replace('_',' ',ucwords($label,'_')) }}</span><b>{{ number_format($value) }}</b></div>@endforeach</div>
<div class="card"><h3>Recent OTP delivery and verification records</h3><div class="table-wrap"><table><thead><tr><th>Channel</th><th>Purpose</th><th>Destination</th><th>Attempts</th><th>Status</th><th>Created</th></tr></thead><tbody>
@foreach($events as $event)<tr><td>{{ $event->channel }}</td><td>{{ $event->purpose }}</td><td>{{ $event->destination }}</td><td>{{ $event->attempts }}/{{ $event->max_attempts }}</td><td><span class="badge {{ $event->verified_at ? 'active':'' }}">{{ $event->verified_at ? 'verified' : (($event->expires_at && now()->greaterThan($event->expires_at)) ? 'expired':'pending') }}</span></td><td>{{ $event->created_at }}</td></tr>@endforeach
</tbody></table></div></div>
@endsection