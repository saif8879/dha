@extends('layouts.auth')
@section('title', 'Verify account - Dhanode')
@section('story-title', 'Secure from the very first step.')
@section('story-copy', 'Verify one trusted contact method now. You can add and secure additional channels from your account settings later.')
@section('step-label', 'Contact verification')
@section('step', 'Step 2 of 6')
@section('progress', '32%')
@section('content')
<div class="auth-kicker">Confirm it’s you</div>
<h2 class="auth-title">Verify your account</h2>
<p class="auth-subtitle">{{ $user->mobile ? 'Enter the six-digit SMS code sent to your mobile number.' : 'Enter the six-digit code sent to your email address.' }}</p>
@if(session('status'))<div id="otp-status" class="alert alert-success"><i class="bi bi-check-circle me-2"></i>{{ session('status') }}@if(session('debug_registration_otps'))<div class="mt-1"><strong>Test: {{ json_encode(session('debug_registration_otps')) }}</strong></div>@endif</div>@endif
@if($errors->any())<div class="alert alert-danger"><i class="bi bi-exclamation-circle me-2"></i>{{ $errors->first() }}</div>@endif
<form method="POST" action="{{ route('admin.registration-onboarding.verify-email-and-mobile', absolute: false) }}">
    @csrf
    <div class="mb-3"><label for="channel" class="form-label">Verification channel</label><select id="channel" name="channel" class="form-select">@if($user->mobile)<option value="mobile">Mobile SMS — ******{{ substr($user->mobile,-4) }}</option>@elseif($user->email)<option value="email">Email — {{ substr($user->email,0,1) }}***{{ strstr($user->email,'@') }}</option>@endif</select></div>
    <div class="mb-4"><label for="otp" class="form-label">Six-digit verification code</label><input id="otp" class="form-control otp-input" name="otp" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" placeholder="{{ $staticOtp ?? '••••••' }}" value="{{ old('otp', $staticOtp ?? '') }}" required autofocus autocomplete="one-time-code"></div>
    <div class="form-hint mb-3" id="otp-countdown" aria-live="polite"></div>
    <button id="verify-otp" class="btn btn-auth w-100">Verify and continue <i class="bi bi-arrow-right ms-2"></i></button>
</form>
<form class="text-center mt-3" method="POST" action="{{ route('admin.registration-onboarding.verify-email-and-mobile.resend', absolute: false) }}">
    @csrf
    <input id="resend-channel" type="hidden" name="channel" value="{{ $user->mobile ? 'mobile' : 'email' }}">
    <button id="resend-otp" class="btn btn-link auth-link p-0" type="submit" disabled>Resend code</button>
    <span id="resend-countdown" class="small text-muted ms-1" aria-live="polite"></span>
</form>
<p class="form-hint text-center mt-2"><i class="bi bi-shield-check me-1"></i>Your OTP remains valid for 5 minutes.</p>
<script>
(() => {
    const input = document.getElementById('otp');
    const channel = document.getElementById('channel');
    const resendChannel = document.getElementById('resend-channel');
    const status = document.getElementById('otp-status');
    const label = document.getElementById('otp-countdown');
    const button = document.getElementById('verify-otp');
    const resendButton = document.getElementById('resend-otp');
    const resendLabel = document.getElementById('resend-countdown');
    let remaining = {{ (int) ($otpExpiresIn ?? 0) }};
    let resendRemaining = {{ (int) ($resendAvailableIn ?? 0) }};
    const format = seconds => Math.floor(seconds / 60) + ':' + String(seconds % 60).padStart(2, '0');
    channel.addEventListener('change', () => resendChannel.value = channel.value);
    input.addEventListener('input', () => {
        input.value = input.value.replace(/\D/g, '').slice(0, 6);
        if (status) status.remove();
    });
    const render = () => {
        label.textContent = remaining > 0 ? 'Code expires in ' + format(remaining) : 'This code has expired. Request a new OTP.';
        button.disabled = remaining <= 0;
        if (remaining-- > 0) window.setTimeout(render, 1000);
    };
    const renderResend = () => {
        resendButton.disabled = resendRemaining > 0;
        resendLabel.textContent = resendRemaining > 0 ? 'available in ' + format(resendRemaining) : 'available now';
        if (resendRemaining-- > 0) window.setTimeout(renderResend, 1000);
    };
    render();
    renderResend();
})();
</script>
@endsection
