@extends('layouts.auth')
@section('title', 'Workspace ready - Dhanode')
@section('story-title', 'Welcome to a smarter way of working.')
@section('story-copy', 'Your Dhanode workspace is ready to help your team connect with customers, automate follow-ups and grow with confidence.')
@section('content')
<div class="text-center">
    <div class="success-mark"><i class="bi bi-check2"></i></div>
    <div class="auth-kicker">Setup complete</div>
    <h2 class="auth-title">Your workspace is ready</h2>
    <p class="auth-subtitle">Your business workspace, starter plan and 100 AI credits have been provisioned successfully.</p>
    <div class="alert alert-success text-start mb-4"><i class="bi bi-envelope-check me-2"></i>A confirmation message has been sent to your verified contact.</div>
    <a href="{{ route('admin.authentication.login-email-or-mobile') }}" class="btn btn-auth w-100 d-flex align-items-center justify-content-center">Continue to sign in <i class="bi bi-arrow-right ms-2"></i></a>
</div>
@endsection
