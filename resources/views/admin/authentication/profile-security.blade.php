@extends('layouts.admin')

@section('content')
<x-page-header title="Profile & Security" subtitle="Manage your account, two-factor authentication, and active sessions." :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Profile & Security' => '#']"/>
<div class="row g-4">
<div class="col-lg-6"><div class="card card-custom p-4"><h5 class="fw-bold text-navy mb-3">Account Information</h5>
<form action="{{ route('admin.authentication.profile-security') }}" method="post">@csrf
<label class="form-label">Full Name</label><input name="name" class="form-control mb-3" maxlength="100" pattern="[\p{L}\p{M} .'\-]+" value="{{ old('name',$user->name) }}" required>
<label class="form-label">Email</label><input name="email" type="email" class="form-control mb-3" value="{{ old('email',$user->email) }}">
<label class="form-label">Mobile</label><input id="profile-mobile" name="mobile" inputmode="numeric" pattern="[0-9]{10}" maxlength="10" class="form-control mb-3" value="{{ old('mobile',$user->mobile) }}">
<button class="btn btn-primary">Save profile</button></form></div></div>
<div class="col-lg-6"><div class="card card-custom p-4"><h5 class="fw-bold text-navy mb-3">Security</h5>
<div class="border rounded p-3 mb-3"><strong>Passwordless OTP</strong><span class="badge bg-success float-end">Enabled</span><div class="small text-muted">OTP values are hashed and expire automatically.</div></div>
<div class="border rounded p-3 mb-3"><strong>Authenticator 2FA</strong>
@if($user->two_factor_confirmed_at)<span class="badge bg-success float-end">Enabled</span>
<form method="post" action="{{ route('admin.authentication.2fa.disable') }}" class="mt-3">@csrf @method('DELETE')
<input name="code" class="form-control mb-2" placeholder="Authenticator or recovery code" required>
<button class="btn btn-outline-danger">Disable 2FA</button></form>
@else<span class="badge bg-secondary float-end">Disabled</span><div class="mt-3"><a class="btn btn-primary" href="{{ route('admin.authentication.2fa.setup') }}">Set up 2FA with QR</a></div>@endif
</div>
<a href="{{ route('admin.authentication.session-device-management') }}" class="btn btn-outline-primary">Manage active sessions</a>
@if($user->two_factor_confirmed_at)<a href="{{ route('admin.authentication.2fa.recovery-codes') }}" class="btn btn-link">Recovery codes</a>@endif
</div></div></div>
<script>document.getElementById('profile-mobile').addEventListener('input', function () { this.value = this.value.replace(/\D/g, '').slice(0, 10); });</script>
@endsection
