@extends('layouts.auth')
@section('title', 'Workspace ready - Dhanode')
@section('story-title', 'Welcome to a smarter way of working.')
@section('story-copy', 'Your Dhanode workspace is ready to help your team connect with customers, automate follow-ups and grow with confidence.')
@section('content')
<div class="text-center">
    <div class="success-mark"><i class="bi bi-check2"></i></div>
    <div class="auth-kicker">Setup complete</div>
    <h2 class="auth-title">Your workspace is ready</h2>
    {{-- A new account has no package and no credits (owner decision, 10 Dec 2026). The free trial is started from My Plan. --}}
    @php($B = \App\Services\Billing\MonthlyBundle::class)
    <p class="auth-subtitle">Your business workspace has been created.</p>
    <div class="alert alert-info text-start mb-4"><i class="bi bi-gift me-2"></i>Your wallet starts at 0 credits. After you sign in, open <b>My Plan</b> and press <b>Start free trial</b> to get {{ $B::credits($B::trialUnits()) }} credits for {{ $B::trialDays() }} days.</div>
    <a href="{{ route('login') }}" class="btn btn-auth w-100 d-flex align-items-center justify-content-center">Continue to sign in <i class="bi bi-arrow-right ms-2"></i></a>
</div>
@endsection
