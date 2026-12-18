@extends('layouts.auth-entry')
@section('title', 'Sign in - Dhanode')
@section('content')
<header class="entry-heading">
    <h1 id="entry-title">Sign in</h1>
    <p>Use your email or mobile number.</p>
</header>
@if(session('status'))<div class="alert alert-info" role="status"><i class="bi bi-info-circle" aria-hidden="true"></i>{{ session('status') }}</div>@endif
@if(session('google_error'))<div class="alert alert-danger" role="alert"><i class="bi bi-exclamation-circle" aria-hidden="true"></i>{{ session('google_error') }}</div>@endif
@if($errors->any())<div class="alert alert-danger" role="alert" id="login-error"><i class="bi bi-exclamation-circle" aria-hidden="true"></i>{{ $errors->first() }}</div>@endif
<form action="{{ route('admin.authentication.login-email-or-mobile', absolute: false) }}" method="POST" data-otp-form>
    @csrf
    <div class="entry-field">
        <label for="login" class="visually-hidden">Email or mobile number</label>
        <div class="entry-input">
            <i class="bi bi-person" aria-hidden="true"></i>
            <input type="text" name="login" id="login" class="form-control" value="{{ old('login') }}" placeholder="Email or mobile number" required autocomplete="username" autocapitalize="none" spellcheck="false" @if($errors->any()) aria-invalid="true" aria-describedby="login-error" @endif>
        </div>
    </div>
    <button type="submit" class="entry-submit"><span data-button-label>Send OTP</span><i class="bi bi-arrow-right" aria-hidden="true"></i></button>
    <p class="entry-security"><i class="bi bi-lock" aria-hidden="true"></i><span>Your OTP is valid for 5 minutes and should never be shared.</span></p>
</form>
@include('admin.authentication._google-sign-in')
<footer class="entry-footer">
    <p>Don’t have an account? <a href="{{ route('admin.registration-onboarding.registration-start', absolute: false) }}" class="entry-link">Create account</a></p>
    <a href="{{ route('admin.authentication.forgot-recover-access', absolute: false) }}" class="entry-link entry-help">Need help?</a>
</footer>
@endsection
