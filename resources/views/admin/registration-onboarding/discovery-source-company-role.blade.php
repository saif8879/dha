@extends('layouts.auth')
@section('title', 'Complete setup - Dhanode')
@section('story-title', 'You are one step from your new workspace.')
@section('story-copy', 'Finish the setup and Dhanode will prepare your business dashboard, starter plan and AI credits automatically.')
@section('step-label', 'Final preferences')
@section('step', 'Step 6 of 6')
@section('progress', '100%')
@section('content')
<div class="auth-kicker">Final step</div>
<h2 class="auth-title">Complete your setup</h2>
<p class="auth-subtitle">A little context helps us tailor guidance and workspace permissions to you.</p>
@if($errors->any())<div class="alert alert-danger"><i class="bi bi-exclamation-circle me-2"></i>{{ $errors->first() }}</div>@endif
<form action="{{ route('admin.registration-onboarding.discovery-source-company-role') }}" method="POST">
    @csrf
    <div class="mb-3"><label for="discovery_source" class="form-label">How did you discover Dhanode?</label><select id="discovery_source" name="discovery_source" class="form-select" required><option value="google" @selected(old('discovery_source')==='google')>Google Search</option><option value="social_media" @selected(old('discovery_source')==='social_media')>Social media</option><option value="referral" @selected(old('discovery_source')==='referral')>Friend or colleague</option><option value="ad" @selected(old('discovery_source')==='ad')>Online advertisement</option></select></div>
    <div class="mb-4"><label for="company_role" class="form-label">Your role in the company</label><select id="company_role" name="company_role" class="form-select" required><option value="owner" @selected(old('company_role')==='owner')>Founder / Business owner</option><option value="marketing_manager" @selected(old('company_role')==='marketing_manager')>Marketing lead / Manager</option><option value="sales_manager" @selected(old('company_role')==='sales_manager')>Sales lead / Manager</option><option value="developer" @selected(old('company_role')==='developer')>Technology lead / Developer</option></select></div>
    <button type="submit" class="btn btn-auth w-100">Complete registration <i class="bi bi-check2-circle ms-2"></i></button>
</form>
<p class="form-hint text-center mt-3">Your workspace will be provisioned securely after confirmation.</p>
@endsection
