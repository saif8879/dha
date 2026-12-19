@extends('layouts.auth-entry')
@section('title', 'Book a demo - Dhanode')
@section('content')
<header class="entry-heading">
    <h1 id="entry-title">Choose your demo time</h1>
    <p>{{ $rules['minutes'] }} minutes on Google Meet · {{ $rules['timezone'] }}</p>
</header>
@if(session('error') || $errors->any())<div class="alert alert-warning" role="alert">{{ session('error') ?: $errors->first() }}</div>@endif
@if($slots)
    <form method="post" action="{{ route('website.demo.book') }}">
        @csrf
        <label class="form-label" for="slot">Available times</label>
        <select class="form-select form-select-lg" name="slot" id="slot" required>
            <option value="">Choose a time</option>
            @foreach($slots as $timestamp=>$slot)
                <option value="{{ $timestamp }}">{{ $slot->format('D, j M · g:i A T') }}</option>
            @endforeach
        </select>
        <label class="my-3 text-break"><input type="checkbox" name="invite" value="1" required> Send the meeting invitation to <!--email_off-->{{ $email }}<!--/email_off--> and share this email with the demo host.</label>
        <button class="entry-submit" type="submit">Confirm demo</button>
    </form>
@else
    <p>No open times this week. Your request is saved and our team will call you.</p>
@endif
<footer class="entry-footer"><a class="entry-link" href="{{ route('home') }}">Return to Dhanode</a></footer>
@endsection
