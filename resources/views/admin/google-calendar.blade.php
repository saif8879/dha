@extends('layouts.super-admin')
@section('content')
<x-page-header title="Demo availability" subtitle="Choose when verified website visitors can book a Google Meet demo."/>
@if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
<div class="card border-0 shadow-sm rounded-4 p-4" style="max-width: 760px">
    <h2 class="h5">Google Calendar</h2>
    <p>Your primary calendar is checked for conflicts before every booking. Visitors can choose a time in the next seven days, at least one hour in advance.</p>
    <div class="d-flex gap-3 align-items-center flex-wrap">
        <a class="btn btn-outline-primary" href="{{ route('admin.demo-bookings.google.connect') }}">{{ $connected ? 'Reconnect Google Calendar' : 'Connect Google Calendar' }}</a>
        <a href="{{ route('super-admin.operations-support.demo-requests') }}">Demo requests</a>
    </div>
    @if($connected)
        <hr>
        <p class="fw-semibold">{{ $active ? 'Your calendar is accepting bookings.' : ($other ? 'Another admin hosts the current schedule. Publishing here will replace that schedule.' : 'Online booking is paused.') }}</p>
        <form method="post" action="{{ route('admin.demo-bookings.google.update') }}">
            @csrf
            <fieldset class="mb-3"><legend class="fs-6 fw-semibold">Working days</legend>
                @foreach([1=>'Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $day=>$label)
                    <label class="me-2 mb-1"><input type="checkbox" name="days[]" value="{{ $day }}" @checked(in_array($day,$rules['days']))> {{ $label }}</label>
                @endforeach
            </fieldset>
            <div class="row g-3">
                <label class="col-sm-4">Start<input type="time" class="form-control" name="start" value="{{ $rules['start'] }}" required></label>
                <label class="col-sm-4">End<input type="time" class="form-control" name="end" value="{{ $rules['end'] }}" required></label>
                <label class="col-sm-4">Demo length<select class="form-select" name="minutes">
                    @foreach([15,30,45,60] as $minutes)<option value="{{ $minutes }}" @selected($rules['minutes']==$minutes)>{{ $minutes }} minutes</option>@endforeach
                </select></label>
                <label class="col-12">Time zone<select class="form-select" name="timezone">
                    @foreach(timezone_identifiers_list() as $tz)<option @selected($tz===$rules['timezone'])>{{ $tz }}</option>@endforeach
                </select></label>
            </div>
            <label class="my-3"><input type="checkbox" name="confirm" value="1" required> Allow visitors to book my calendar and send Google invitations to their verified email addresses.</label>
            <button class="btn btn-primary" name="action" value="publish">Publish availability</button>
        </form>
        <form method="post" action="{{ route('admin.demo-bookings.google.update') }}" class="d-flex gap-2 mt-3">
            @csrf
            @if($active)<button class="btn btn-outline-secondary" name="action" value="disable">Pause bookings</button>@endif
            <button class="btn btn-outline-danger" name="action" value="disconnect">Disconnect calendar</button>
        </form>
    @endif
</div>
@endsection
