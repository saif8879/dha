@extends('layouts.auth')
@section('title', 'Customer channels - Dhanode')
@section('story-title', 'Never let a valuable lead slip away.')
@section('story-copy', 'Connect the channels customers already use. Dhanode keeps enquiries organized and ready for timely follow-up.')
@section('step-label', 'Customer channels')
@section('step', 'Step 4 of 6')
@section('progress', '64%')
@section('content')
<div class="auth-kicker">Lead capture</div>
<h2 class="auth-title">Where do customers find you?</h2>
<p class="auth-subtitle">Select your primary enquiry channels. Choose every option that applies.</p>
@if($errors->any())<div class="alert alert-danger"><i class="bi bi-exclamation-circle me-2"></i>{{ $errors->first() }}</div>@endif
<form id="source-form" action="{{ route('admin.registration-onboarding.customer-source-selection') }}" method="POST">
    @csrf
    <div class="choice-grid mb-4">
        @foreach([
            ['meta_ads','s1','bi-meta','Meta & Facebook Ads','Lead forms and campaigns'],
            ['whatsapp','s2','bi-whatsapp','WhatsApp','Messages and enquiries'],
            ['website','s3','bi-globe2','Website','Forms and landing pages'],
            ['referrals','s4','bi-people','Referrals','Customers and partners'],
        ] as [$value,$id,$icon,$label,$hint])
        <div class="choice"><input type="checkbox" name="sources[]" value="{{ $value }}" id="{{ $id }}" @checked(in_array($value,old('sources',['meta_ads','whatsapp'])))><label for="{{ $id }}"><i class="bi {{ $icon }}"></i><span><b>{{ $label }}</b><small>{{ $hint }}</small></span></label></div>
        @endforeach
    </div>
    <button type="submit" class="btn btn-auth w-100">Save and continue <i class="bi bi-arrow-right ms-2"></i></button>
</form>
<script>document.getElementById('source-form').addEventListener('submit', function (event) { if (!this.querySelector('input[name="sources[]"]:checked')) { event.preventDefault(); alert('Select at least one customer channel.'); } });</script>
@endsection
