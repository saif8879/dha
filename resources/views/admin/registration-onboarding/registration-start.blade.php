@extends('layouts.auth-entry')
@section('title', 'Create account - Dhanode')
@section('card-class', 'entry-register')
@section('content')
<header class="entry-heading">
    <div class="entry-step">Account details · Step 1 of 6</div>
    <h1 id="entry-title">Create account</h1>
    <p>Get started with your email or mobile number.</p>
</header>
@if($errors->any())<div class="alert alert-danger" role="alert"><i class="bi bi-exclamation-circle" aria-hidden="true"></i>{{ $errors->first() }}</div>@endif
<form method="POST" action="{{ route('admin.registration-onboarding.registration-start', absolute: false) }}" data-otp-form>
    @csrf
    <div class="entry-field">
        <label for="name">Full name</label>
        <div class="entry-input"><i class="bi bi-person" aria-hidden="true"></i><input id="name" class="form-control" name="name" maxlength="100" pattern="[\p{L}\p{M} .'\-]+" value="{{ old('name',$pendingUser?->name) }}" placeholder="Your full name" required autocomplete="name" aria-describedby="name-hint"></div>
        <p class="entry-field-note" id="name-hint">Letters, spaces, dots, apostrophes and hyphens only.</p>
    </div>
    <div class="entry-field">
        <label for="email">Email address <span>(optional with mobile)</span></label>
        <div class="entry-input"><i class="bi bi-envelope" aria-hidden="true"></i><input id="email" class="form-control" type="email" name="email" maxlength="190" value="{{ old('email',$pendingUser?->email) }}" placeholder="you@company.com" autocomplete="email" autocapitalize="none" spellcheck="false" aria-describedby="contact-hint"></div>
    </div>
    <div class="entry-field">
        <label for="mobile">Mobile number <span>(optional with email)</span></label>
        <div class="entry-phone"><input class="form-control" name="mobile_country_code" aria-label="Country code" value="{{ old('mobile_country_code',$pendingUser?->mobile_country_code ?? '+91') }}" pattern="\+[1-9][0-9]{0,3}" maxlength="5" autocomplete="tel-country-code"><input id="mobile" class="form-control" name="mobile" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" value="{{ old('mobile',$pendingUser?->mobile) }}" placeholder="Mobile number" autocomplete="tel-national" aria-describedby="contact-hint"></div>
        <p class="entry-field-note" id="contact-hint">Enter at least one: email address or mobile number.</p>
    </div>
    <div class="entry-check">
        <input id="accept_terms" type="checkbox" name="accept_terms" value="1" required @checked(old('accept_terms'))>
        <label for="accept_terms">I am 18 or older and I agree to the <a href="{{ route('website.terms') }}" target="_blank" rel="noopener">Terms of Service</a>, <a href="{{ route('website.privacy') }}" target="_blank" rel="noopener">Privacy Policy</a> and <a href="{{ route('website.acceptable-use') }}" target="_blank" rel="noopener">Acceptable Use Policy</a>.</label>
    </div>
    <button type="submit" class="entry-submit"><span data-button-label>Send OTP</span><i class="bi bi-arrow-right" aria-hidden="true"></i></button>
    <p class="entry-security"><i class="bi bi-lock" aria-hidden="true"></i><span>Verify your contact securely with a one-time password.</span></p>
</form>
@include('admin.authentication._google-sign-in')
<footer class="entry-footer">
    <p>Already have an account? <a class="entry-link" href="{{ route('login', absolute: false) }}">Sign in</a></p>
    <a href="{{ route('admin.authentication.forgot-recover-access', absolute: false) }}" class="entry-link entry-help">Need help?</a>
</footer>
@endsection
@push('scripts')
<script>document.getElementById('mobile').addEventListener('input', function () { this.value = this.value.replace(/\D/g, '').slice(0, 10); });</script>
@endpush
