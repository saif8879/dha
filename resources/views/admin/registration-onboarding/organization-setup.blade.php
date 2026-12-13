@extends('layouts.auth')
@section('title', 'Business setup - Dhanode')
@section('story-title', 'A workspace shaped around your business.')
@section('story-copy', 'Your organization profile helps us personalize dashboards, workflows and AI assistance for the way your team operates.')
@section('step-label', 'Business profile')
@section('step', 'Step 3 of 6')
@section('progress', '48%')
@section('content')
<div class="auth-kicker">Workspace setup</div>
<h2 class="auth-title">Tell us about your business</h2>
<p class="auth-subtitle">These details create your primary workspace. You can refine the complete business profile later.</p>
@if($errors->any())<div class="alert alert-danger"><i class="bi bi-exclamation-circle me-2"></i>{{ $errors->first() }}</div>@endif
<form action="{{ route('admin.registration-onboarding.organization-setup') }}" method="POST">
    @csrf
    <div class="mb-3"><label for="organization_name" class="form-label">Organization or business name</label><div class="input-icon"><i class="bi bi-building"></i><input id="organization_name" type="text" name="organization_name" class="form-control" value="{{ old('organization_name') }}" placeholder="Acme Technologies Pvt. Ltd." required autofocus autocomplete="organization"></div></div>
    <div class="mb-3"><label for="category_id" class="form-label">Business type</label><select id="category_id" name="category_id" class="form-select" required><option value="">Choose your business type</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected((string) old('category_id') === (string) $category->id)>{{ $category->name }}</option>@endforeach</select></div>
    <div class="mb-4"><label for="team_size" class="form-label">Current team size</label><select id="team_size" name="team_size" class="form-select" required><option value="1-5" @selected(old('team_size')==='1-5')>1 – 5 team members</option><option value="6-20" @selected(old('team_size')==='6-20')>6 – 20 team members</option><option value="21-50" @selected(old('team_size')==='21-50')>21 – 50 team members</option><option value="50+" @selected(old('team_size')==='50+')>More than 50</option></select></div>
    <button type="submit" class="btn btn-auth w-100">Continue setup <i class="bi bi-arrow-right ms-2"></i></button>
</form>
@endsection
