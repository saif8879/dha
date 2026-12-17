@extends('layouts.admin')
@section('content')
<x-page-header title="Logged-in Devices" subtitle="See where your account is signed in. Sign out a lost or stolen device at once." :breadcrumbs="['Dashboard'=>'/admin/dashboard/owner-dashboard','Logged-in Devices'=>'#']"/>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
@php($others = $sessions->where('is_current', false)->count())
<div class="card card-custom p-4 mb-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
        <h5 class="mb-0">Signed-in devices</h5>
        <button type="button" class="btn btn-sm btn-danger" data-bs-toggle="collapse" data-bs-target="#sign-out-others" aria-expanded="false" aria-controls="sign-out-others" @disabled($others === 0 && $devices->isEmpty())>Sign out all other devices</button>
    </div>
    <div class="collapse" id="sign-out-others">
        <div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3" role="alert">
            <div><strong>Sign out everywhere else?</strong> Every other browser and the Dhanode mobile app will be signed out. You stay signed in on this device.</div>
            <form method="post" action="{{ route('admin.authentication.session-device-management.revoke-others') }}" class="d-flex gap-2">@csrf
                <button class="btn btn-sm btn-danger">Yes, sign them out</button>
                <button type="button" class="btn btn-sm btn-light" data-bs-toggle="collapse" data-bs-target="#sign-out-others">Cancel</button>
            </form>
        </div>
    </div>
    <div class="table-responsive"><table class="table align-middle"><thead><tr><th>Device</th><th>IP</th><th>Last active</th><th></th></tr></thead><tbody>
    @forelse($sessions as $session)<tr><td><strong>{{ $session->device_name ?: 'Web Browser' }}</strong>@if($session->is_current)<span class="badge bg-success ms-2">This device</span>@endif<div class="small text-muted">{{ Str::limit($session->user_agent,65) }}</div></td><td>{{ $session->ip_address ?: 'Unknown' }}</td><td>{{ \App\Support\IndiaTime::short($session->last_activity_at ?: $session->created_at) }}</td><td>@unless($session->is_current)<form method="post" action="/admin/authentication/session-device-management/{{ $session->id }}/revoke">@csrf<button class="btn btn-sm btn-outline-danger">Sign out device</button></form>@endunless</td></tr>@empty<tr><td colspan="4" class="text-muted text-center">No signed-in devices.</td></tr>@endforelse
    </tbody></table></div>
</div>
<div class="card card-custom p-4"><h5>Phones with the Dhanode app</h5>@forelse($devices as $device)<div class="border-bottom py-2"><strong>{{ ucfirst($device->platform) }}</strong><span class="badge {{ $device->notification_enabled ? 'bg-success':'bg-secondary' }} float-end">{{ $device->notification_enabled ? 'Alerts on':'Alerts off' }}</span><div class="small text-muted">Last seen: {{ \App\Support\IndiaTime::short($device->last_seen_at, 'Never') }}</div></div>@empty<div class="text-muted">No phones with the app yet.</div>@endforelse</div>
@endsection
