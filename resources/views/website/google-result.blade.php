@extends('layouts.auth-entry')
@section('title', 'Google Calendar - Dhanode')
@section('content')
<header class="entry-heading">
    <h1 id="entry-title">Google Calendar</h1>
    <p role="status">{{ session('success') ?? session('error') ?? 'The reminder link has expired.' }}</p>
    @if(session('meet'))<a class="btn btn-primary my-2" href="{{ session('meet') }}" rel="noreferrer">Open Google Meet</a>@endif
</header>
<a class="entry-link" href="{{ route('home') }}">Return to Dhanode</a>
@endsection
