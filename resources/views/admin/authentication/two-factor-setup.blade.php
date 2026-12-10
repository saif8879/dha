@extends('layouts.admin')
@section('content')
<x-page-header title="Set up two-factor authentication" subtitle="Scan the QR code and confirm one authenticator code." :breadcrumbs="['Security' => route('admin.authentication.profile-security'), '2FA setup' => '#']"/>
<div class="row justify-content-center"><div class="col-lg-7"><div class="card card-custom p-4">
<div class="alert alert-warning d-flex align-items-start gap-2" role="status">
<i class="bi bi-arrow-clockwise mt-1" aria-hidden="true"></i>
<div><strong>Page refreshed, scan the new code.</strong><br><span class="small">Use only the QR code currently shown on this page.</span></div>
</div>
<div class="text-center mb-3">{!! $qrSvg !!}</div>
<p class="text-center small text-muted">Cannot scan? Enter this secret manually:</p>
<div class="alert alert-light text-center font-monospace">{{ $setup['secret'] }}</div>
<form method="post" action="{{ route('admin.authentication.2fa.verify') }}">@csrf
<label class="form-label fw-semibold">Authenticator code</label>
<input name="code" inputmode="numeric" maxlength="6" pattern="[0-9]{6}" class="form-control text-center fs-4 mb-3" required autocomplete="one-time-code">
@error('code')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
<button class="btn btn-primary w-100">Verify and enable 2FA</button>
</form></div></div></div>
@endsection
