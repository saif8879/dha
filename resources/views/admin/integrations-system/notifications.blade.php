@extends('layouts.admin')
@section('content')
<x-page-header title="Notifications" subtitle="Your alerts. Opening an alert marks it as read." :breadcrumbs="['Dashboard'=>'/admin/dashboard/owner-dashboard','Notifications'=>'#']"><x-slot:actions><a class="btn btn-outline-navy btn-sm me-2" href="/admin/authentication/notification-preferences">Choose alerts</a><form method="post" action="{{ route('admin.integrations-system.notifications.read-all') }}">@csrf<button class="btn btn-outline-navy btn-sm" @disabled($unreadCount===0)>Mark all read ({{ $unreadCount }})</button></form></x-slot:actions></x-page-header>
<div class="mb-3"><a class="btn btn-sm {{ request('unread')?'btn-light':'btn-navy' }}" href="{{ route('admin.integrations-system.notifications') }}">All</a> <a class="btn btn-sm {{ request('unread')?'btn-navy':'btn-light' }}" href="{{ route('admin.integrations-system.notifications',['unread'=>1]) }}">Unread</a></div>
<div class="card border-0 shadow-sm"><div class="list-group list-group-flush">
@forelse($notifications as $n)
    @php($data = $n->payload)
    <div class="list-group-item py-3 {{ $n->read_at?'':'dn-unread' }}"><div class="d-flex justify-content-between gap-2"><div>
        @if(!$n->read_at)<span class="dn-unread-dot" aria-hidden="true"></span><span class="visually-hidden">Unread: </span>@endif
        <strong>{{ $data['title']??Illuminate\Support\Str::headline(class_basename($n->type??'Notification')) }}</strong>
        <p class="mb-0 text-muted">{{ $data['message']??$data['body']??'Notification update' }}</p>
        <small>{{ \App\Support\IndiaTime::short($n->created_at) }}</small>
        @if($n->action_label)<div><a class="btn btn-sm btn-outline-primary mt-2" href="{{ route('admin.integrations-system.notifications.open',$n->id) }}">{{ $n->action_label }}</a></div>@endif
    </div>@if(!$n->read_at)<form method="post" action="{{ route('admin.integrations-system.notifications.read',$n->id) }}">@csrf<button class="btn btn-sm btn-link">Mark read</button></form>@endif</div></div>
@empty
    <div class="dn-empty" role="status"><span class="dn-empty-icon" aria-hidden="true"><i class="bi bi-bell"></i></span><p class="dn-empty-title">No notifications.</p><p class="dn-empty-hint">New leads, messages and wallet alerts will show here.</p></div>
@endforelse
</div>@if($notifications->hasPages())<div class="card-footer">{{ $notifications->links() }}</div>@endif</div>
@endsection
