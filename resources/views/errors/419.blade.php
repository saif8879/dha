@extends('errors::minimal')

@section('title', 'This page has expired')
@section('code', '419')
@section('message', 'Your session could not be verified. Open a fresh page and try again.')

@php
    $request = request();
    $retry = match (true) {
        $request->is('admin/registration-onboarding/registration-start') => ['/admin/registration-onboarding/registration-start', 'Open signup form'],
        $request->is('admin/registration-onboarding/verify-email-and-mobile', 'admin/registration-onboarding/verify-email-and-mobile/resend') => ['/admin/registration-onboarding/verify-email-and-mobile', 'Open verification form'],
        $request->is('login', 'authentication/login-email-or-mobile', 'admin/authentication/login-email-or-mobile') => ['/login', 'Open sign-in form'],
        $request->is('admin/authentication/otp-verification', 'admin/authentication/otp-verification/resend') => ['/admin/authentication/otp-verification', 'Open verification form'],
        $request->is('admin/authentication/forgot-recover-access') => ['/admin/authentication/forgot-recover-access', 'Open recovery form'],
        default => null,
    };
@endphp

@if($retry)
    @section('primary-action')
        <a class="btn pri" href="{{ $retry[0] }}">{{ $retry[1] }}</a>
    @endsection
@else
    @section('hint', 'Go back, refresh the page and try again.')
@endif
