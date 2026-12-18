@extends('layouts.auth')
@section('title', 'Verify login - Dhanode')
@section('story-title', 'One quick check. Complete peace of mind.')
@section('story-copy', 'Every login is protected with a short-lived verification code so only authorized people can access your workspace.')
@section('content')
<div class="auth-kicker">Secure verification</div>
<h2 class="auth-title">Enter your OTP</h2>
<p class="auth-subtitle">Enter the six-digit code sent to your selected email address or mobile number.</p>
@if(session('status'))<div id="otp-status" class="alert alert-success"><i class="bi bi-check-circle me-2"></i>{{ session('status') }}@if(session('debug_otp'))<div class="mt-1"><strong>Test OTP: {{ session('debug_otp') }}</strong></div>@endif</div>@endif
@if($errors->any())<div class="alert alert-danger"><i class="bi bi-exclamation-circle me-2"></i>{{ $errors->first() }}</div>@endif
<form action="{{ route('admin.authentication.otp-verification', absolute: false) }}" method="POST">
    @csrf
    <div class="mb-4">
        <label for="otp" class="form-label">Six-digit verification code</label>
        <input id="otp" name="otp" class="form-control otp-input" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" required autofocus autocomplete="one-time-code" placeholder="••••••">
    </div>
    @if($twoFactorRequired ?? false)
    <div class="mb-4">
        <label for="two_factor_code" class="form-label">Authenticator or recovery code</label>
        <div class="input-icon"><i class="bi bi-shield-lock"></i><input id="two_factor_code" name="two_factor_code" class="form-control" maxlength="20" required autocomplete="one-time-code" placeholder="Enter your second-factor code"></div>
        <div class="form-hint">Two-factor authentication is enabled for this account.</div>
    </div>
    @endif
    <div class="form-hint mb-3" id="otp-countdown" aria-live="polite"></div>
    <button id="verify-otp" class="btn btn-auth w-100">Verify and continue <i class="bi bi-arrow-right ms-2"></i></button>
</form>
<form class="text-center mt-4" method="POST" action="{{ route('admin.authentication.otp-verification.resend', absolute: false) }}">
    @csrf
    <button id="resend-otp" class="btn btn-link auth-link p-0" type="submit" disabled>Resend code</button>
    <span id="resend-countdown" class="small text-muted ms-1" aria-live="polite"></span>
</form>
<div class="text-center mt-2 small text-muted">OTP remains valid for 5 minutes. Need a different contact? <a class="auth-link" href="{{ route('login', absolute: false) }}">Go back</a></div>
<script>
(() => {
    const input = document.getElementById('otp');
    const status = document.getElementById('otp-status');
    const label = document.getElementById('otp-countdown');
    const button = document.getElementById('verify-otp');
    const resendButton = document.getElementById('resend-otp');
    const resendLabel = document.getElementById('resend-countdown');
    let remaining = {{ (int) ($otpExpiresIn ?? 0) }};
    let resendRemaining = {{ (int) ($resendAvailableIn ?? 0) }};
    const format = seconds => Math.floor(seconds / 60) + ':' + String(seconds % 60).padStart(2, '0');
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
