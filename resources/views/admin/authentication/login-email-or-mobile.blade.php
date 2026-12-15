@extends('layouts.auth-entry')
@section('title', 'Sign in - Dhanode')
@section('content')
<header class="entry-heading">
    <h1 id="entry-title">Sign in</h1>
    <p>Use your email or mobile number.</p>
</header>
@if(session('status'))<div class="alert alert-info" role="status"><i class="bi bi-info-circle" aria-hidden="true"></i>{{ session('status') }}</div>@endif
@if($errors->any())<div class="alert alert-danger" role="alert" id="login-error"><i class="bi bi-exclamation-circle" aria-hidden="true"></i>{{ $errors->first() }}</div>@endif
<form action="{{ route('admin.authentication.login-email-or-mobile') }}" method="POST" data-otp-form>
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
@if(\App\Services\Auth\GoogleOAuth::configured('login'))
    <a href="{{ route('google.redirect') }}" class="entry-google">
        <svg aria-hidden="true" width="22" height="22" viewBox="0 0 48 48">
            <path fill="#EA4335" d="M24 9.5c3.54 0 6.71 1.22 9.21 3.6l6.85-6.85C35.9 2.38 30.47 0 24 0 14.62 0 6.51 5.38 2.56 13.22l7.98 6.19C12.43 13.72 17.74 9.5 24 9.5Z"/>
            <path fill="#4285F4" d="M46.98 24.55c0-1.57-.15-3.09-.38-4.55H24v9.02h12.94c-.58 2.96-2.26 5.48-4.78 7.18l7.73 6c4.52-4.18 7.09-10.36 7.09-17.65Z"/>
            <path fill="#FBBC05" d="M10.54 28.59a14.45 14.45 0 0 1 0-9.18l-7.98-6.19a24 24 0 0 0 0 21.56Z"/>
            <path fill="#34A853" d="M24 48c6.48 0 11.93-2.13 15.89-5.8l-7.73-6c-2.15 1.45-4.92 2.3-8.16 2.3-6.26 0-11.57-4.22-13.46-9.91l-7.98 6.19C6.51 42.62 14.62 48 24 48Z"/>
        </svg>
        Continue with Google
    </a>
@endif
<footer class="entry-footer">
    <p>Don’t have an account? <a href="{{ route('admin.registration-onboarding.registration-start') }}" class="entry-link">Create account</a></p>
    <a href="{{ route('admin.authentication.forgot-recover-access') }}" class="entry-link entry-help">Need help?</a>
</footer>
@endsection
