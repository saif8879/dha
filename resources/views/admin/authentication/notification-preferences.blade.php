@extends('layouts.admin')

@section('content')
<x-page-header
    title="Notification Settings"
    subtitle="Choose which alerts you get for {{ session('active_business_name') ?: 'this business' }}. Alerts you turn off are not sent to you."
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Notifications' => '/admin/integrations-system/notifications', 'Notification Settings' => '#']"
/>
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

<form action="/admin/authentication/notification-preferences" method="POST" class="card card-custom p-4" style="max-width:720px">
    @csrf
    @foreach($events as $type => $event)
        <div class="form-check form-switch py-2 border-bottom">
            <input type="hidden" name="events[{{ $type }}]" value="0">
            <input class="form-check-input" type="checkbox" role="switch" name="events[{{ $type }}]" value="1" id="event-{{ $type }}" @checked($event['enabled'])>
            <label class="form-check-label fw-semibold text-navy" for="event-{{ $type }}">{{ $event['title'] }}<span class="d-block text-muted fw-normal small">{{ $event['description'] }}</span></label>
        </div>
    @endforeach
    <p class="small text-muted mt-3 mb-3">Low credit balance alerts go to the owner and admins only.</p>
    <div><button type="submit" class="btn btn-navy">Save preferences</button></div>
</form>
@endsection
