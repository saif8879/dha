@extends('layouts.admin')

@section('content')
<x-page-header title="My Profile" subtitle="Your name, email and mobile number, two-factor sign-in and logged-in devices." :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'My Profile' => '#']"/>
@include('admin.authentication._two-factor-reminder')
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
@if(session('debug_otp'))<div class="alert alert-info small">Test code: {{ session('debug_otp') }}</div>@endif
<div class="row g-4">
<div class="col-lg-6"><div class="card card-custom p-4"><h5 class="fw-bold text-navy mb-3">Account Information</h5>
@if($pendingContact)
<div class="border rounded p-3 mb-3 bg-light" data-contact-otp>
    <p class="mb-2"><strong>Check your {{ $pendingContact['channel'] === 'email' ? 'email' : 'phone' }}.</strong> Enter the 6-digit code we sent to {{ $pendingContact['shown'] }}. Your {{ $pendingContact['channel'] === 'email' ? 'email' : 'mobile number' }} changes only after the code is checked.</p>
    <form method="post" action="{{ route('admin.authentication.profile-security.verify-contact') }}" class="d-flex flex-wrap gap-2 align-items-start">@csrf
        <input name="otp" class="form-control" style="max-width:11rem" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code" placeholder="6-digit code" aria-label="6-digit code" required>
        <button class="btn btn-navy">Confirm change</button>
    </form>
    <form method="post" action="{{ route('admin.authentication.profile-security.cancel-contact') }}" class="mt-2">@csrf<button class="btn btn-link btn-sm p-0">Cancel the change</button></form>
    <p class="small text-muted mb-0 mt-2">No code? Wait a minute, then press Save profile again to get a new one.</p>
</div>
@endif
<form action="{{ route('admin.authentication.profile-security') }}" method="post">@csrf
<label class="form-label" for="profile-name">Full Name</label><input id="profile-name" name="name" class="form-control mb-3" maxlength="100" pattern="[\p{L}\p{M} .'\-]+" value="{{ old('name',$user->name) }}" required>
<label class="form-label" for="profile-email">Email</label><input id="profile-email" name="email" type="email" class="form-control mb-1 @error('email') is-invalid @enderror" value="{{ old('email',$user->email) }}">
@error('email')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
<p class="small text-muted mb-3">You sign in with this. A new email is saved after you enter the code we send to it.</p>
<label class="form-label" for="profile-mobile">Mobile</label><input id="profile-mobile" name="mobile" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" class="form-control mb-1 @error('mobile') is-invalid @enderror" value="{{ old('mobile',$user->mobile) }}">
@error('mobile')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
<p class="small text-muted mb-3">A new mobile number is saved after you enter the code we send to it by SMS.</p>
@if($user->two_factor_confirmed_at)
<label class="form-label" for="profile-2fa">Authenticator code <span class="text-muted small">(only to change email or mobile)</span></label>
<input id="profile-2fa" name="two_factor_code" class="form-control mb-3" maxlength="20" autocomplete="one-time-code">
@endif
<button class="btn btn-primary">Save profile</button></form></div></div>
<div class="col-lg-6"><div class="card card-custom p-4"><h5 class="fw-bold text-navy mb-3">Security</h5>
<div class="border rounded p-3 mb-3"><strong>Sign-in codes (OTP)</strong><span class="badge bg-success float-end">On</span><div class="small text-muted">Each sign-in code works once and expires in a few minutes.</div></div>
<div class="border rounded p-3 mb-3"><strong>Two-factor sign-in (authenticator app)</strong>
@if($user->two_factor_confirmed_at)<span class="badge bg-success float-end">On</span>
<form method="post" action="{{ route('admin.authentication.2fa.disable') }}" class="mt-3">@csrf @method('DELETE')
<input name="code" class="form-control mb-2" placeholder="Authenticator or recovery code" required>
<button class="btn btn-outline-danger">Turn off two-factor</button></form>
@else<span class="badge bg-secondary float-end">Off</span><div class="small text-muted mt-1">With two-factor on, signing in also needs a code from an app on your phone.</div><div class="mt-3"><a class="btn btn-primary" href="{{ route('admin.authentication.2fa.setup') }}">Turn on two-factor</a></div>@endif
</div>
<a href="{{ route('admin.authentication.session-device-management') }}" class="btn btn-outline-primary">Logged-in devices</a>
@if($user->two_factor_confirmed_at)<a href="{{ route('admin.authentication.2fa.recovery-codes') }}" class="btn btn-link">Recovery codes</a>@endif
</div></div></div>
<script>document.getElementById('profile-mobile').addEventListener('input', function () { this.value = this.value.replace(/\D/g, '').slice(0, 10); });</script>
@endsection
