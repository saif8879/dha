@extends('layouts.auth-entry')
@section('title', 'Google Calendar - Dhanode')
@section('content')
<header class="entry-heading">
    <h1 id="entry-title">Google Calendar</h1>
    <p role="status">{{ session('success') ?? session('error') ?? 'The reminder link has expired.' }}</p>
</header>
<a class="entry-link" href="{{ route('home') }}">Return to Dhanode</a>
@endsection
