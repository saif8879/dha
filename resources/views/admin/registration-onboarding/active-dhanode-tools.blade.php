@extends('layouts.auth')
@section('title', 'Choose tools - Dhanode')
@section('story-title', 'Powerful tools, without the complexity.')
@section('story-copy', 'Start with the capabilities your business needs today. Every module stays connected to the same customer and team data.')
@section('step-label', 'Workspace tools')
@section('step', 'Step 5 of 6')
@section('progress', '82%')
@section('content')
<div class="auth-kicker">Personalize Dhanode</div>
<h2 class="auth-title">Choose your starting tools</h2>
<p class="auth-subtitle">We have selected the recommended setup. You can change these tools at any time.</p>
@if($errors->any())<div class="alert alert-danger"><i class="bi bi-exclamation-circle me-2"></i>{{ $errors->first() }}</div>@endif
<form id="tools-form" action="{{ route('admin.registration-onboarding.active-dhanode-tools') }}" method="POST">
    @csrf
    <div class="stack-choice mb-4">
        @foreach([
            ['ai_training','tool1','bi-stars','AI training & knowledge','Train responses with your approved business information'],
            ['whatsapp_bot','tool2','bi-whatsapp','WhatsApp automation & inbox','Automated assistance with easy human takeover'],
            ['meta_ads_sync','tool3','bi-megaphone','Meta Ads lead sync','Capture campaign leads directly in your pipeline'],
        ] as [$value,$id,$icon,$label,$hint])
        <div class="choice"><input type="checkbox" name="tools[]" value="{{ $value }}" id="{{ $id }}" @checked(in_array($value,old('tools',['ai_training','whatsapp_bot','meta_ads_sync'])))><label for="{{ $id }}"><i class="bi {{ $icon }}"></i><span><b>{{ $label }}</b><small>{{ $hint }}</small></span></label></div>
        @endforeach
    </div>
    <button type="submit" class="btn btn-auth w-100">Continue <i class="bi bi-arrow-right ms-2"></i></button>
</form>
<script>document.getElementById('tools-form').addEventListener('submit', function (event) { if (!this.querySelector('input[name="tools[]"]:checked')) { event.preventDefault(); alert('Select at least one workspace tool.'); } });</script>
@endsection
