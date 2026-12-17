@extends('layouts.admin')
@section('content')
<x-page-header title="Business Details" subtitle="Your business name, contact details, GST and address. They appear on your quotes, invoices and messages." :breadcrumbs="['Dashboard'=>'/admin/dashboard/owner-dashboard','Business Details'=>'#']" />
@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger" role="alert">Please correct the marked fields.</div>@endif
@if($prefilled && ! $errors->any())<div class="alert alert-info small" role="note"><i class="bi bi-info-circle me-1"></i> We filled in some empty boxes from your sign-up details. Check them and press Save.</div>@endif
@php
    $field = fn (string $name) => $errors->has($name) ? 'is-invalid' : '';
    $describe = fn (string $name) => $errors->has($name) ? 'aria-describedby='.$name.'-error aria-invalid=true' : '';
@endphp
<div class="card card-custom p-4 max-w-3xl">
<form action="/admin/business-setup/business-profile" method="POST" enctype="multipart/form-data" novalidate>@csrf
    <h2 class="h6 fw-bold text-navy mb-3">About your business</h2>
    <div class="row g-3">
        <div class="col-md-6"><label class="form-label" for="name">Brand name <span class="text-danger">*</span></label><input id="name" name="name" maxlength="190" class="form-control {{ $field('name') }}" value="{{ old('name',$business->name ?? '') }}" {{ $describe('name') }}>@error('name')<div id="name-error" class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="col-md-6"><label class="form-label" for="legal_name">Legal name</label><input id="legal_name" name="legal_name" maxlength="190" class="form-control {{ $field('legal_name') }}" value="{{ old('legal_name',$business->legal_name ?? '') }}" {{ $describe('legal_name') }}><div class="form-text">The name on your GST or company papers, if it is different.</div>@error('legal_name')<div id="legal_name-error" class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="col-md-6"><label class="form-label" for="category_id">Business type <span class="text-danger">*</span></label><select id="category_id" name="category_id" class="form-select {{ $field('category_id') }}" {{ $describe('category_id') }}>@foreach($categories as $category)<option value="{{ $category->id }}" @selected((string) old('category_id', $business->category_id ?? '') === (string) $category->id)>{{ $category->name }}</option>@endforeach</select><div class="form-text">Teach AI asks questions for this type of business.</div>@error('category_id')<div id="category_id-error" class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="col-md-6"><label class="form-label" for="gst_number">GSTIN</label><input id="gst_number" name="gst_number" maxlength="20" class="form-control text-uppercase {{ $field('gst_number') }}" value="{{ old('gst_number',$business->gst_number ?? '') }}" placeholder="27ABCDE1234F1Z5" autocomplete="off" {{ $describe('gst_number') }}><div class="form-text">Optional. 15 characters, from your GST certificate.</div>@error('gst_number')<div id="gst_number-error" class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="col-12"><label class="form-label" for="description">About the business</label><textarea id="description" name="description" maxlength="5000" rows="4" class="form-control {{ $field('description') }}" {{ $describe('description') }}>{{ old('description',$business->description ?? '') }}</textarea>@error('description')<div id="description-error" class="invalid-feedback">{{ $message }}</div>@enderror</div>
    </div>

    <h2 class="h6 fw-bold text-navy mt-4 mb-3">Contact details</h2>
    <div class="row g-3">
        @if($owner)<div class="col-12"><span class="small text-muted">Owner:</span> <span class="fw-semibold">{{ $owner->name }}</span></div>@endif
        <div class="col-md-6"><label class="form-label" for="email">Business email</label><input id="email" type="email" name="email" maxlength="190" class="form-control {{ $field('email') }}" value="{{ old('email',$prefill['email']) }}" {{ $describe('email') }}>@error('email')<div id="email-error" class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="col-md-6"><label class="form-label" for="phone">Business phone</label>
            <div class="input-group has-validation">
                <select name="phone_country_code" class="form-select flex-grow-0 w-auto {{ $field('phone_country_code') }}" aria-label="Country code">@foreach($countryCodes as $code)<option value="{{ $code }}" @selected(old('phone_country_code', $prefill['phone_country_code']) === $code)>{{ $code }}</option>@endforeach</select>
                <input id="phone" name="phone" inputmode="numeric" maxlength="15" class="form-control {{ $field('phone') }}" value="{{ old('phone',$prefill['phone']) }}" {{ $describe('phone') }}>
                @error('phone')<div id="phone-error" class="invalid-feedback">{{ $message }}</div>@enderror
                @error('phone_country_code')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
        <div class="col-md-6"><label class="form-label" for="website">Website</label><input id="website" name="website" maxlength="500" class="form-control {{ $field('website') }}" value="{{ old('website',$business->website_url ?? '') }}" placeholder="example.com" {{ $describe('website') }}>@error('website')<div id="website-error" class="invalid-feedback">{{ $message }}</div>@enderror</div>
    </div>

    <h2 class="h6 fw-bold text-navy mt-4 mb-3">Address</h2>
    <div class="row g-3">
        <div class="col-md-6"><label class="form-label" for="line1">Address line 1</label><input id="line1" name="line1" maxlength="255" class="form-control {{ $field('line1') }}" value="{{ old('line1',$address->line1 ?? '') }}" placeholder="Shop or office number, building, street" {{ $describe('line1') }}>@error('line1')<div id="line1-error" class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="col-md-6"><label class="form-label" for="line2">Address line 2</label><input id="line2" name="line2" maxlength="255" class="form-control {{ $field('line2') }}" value="{{ old('line2',$address->line2 ?? '') }}" placeholder="Area or landmark" {{ $describe('line2') }}>@error('line2')<div id="line2-error" class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="col-md-4"><label class="form-label" for="city_name">City</label><input id="city_name" name="city_name" maxlength="150" class="form-control {{ $field('city_name') }}" value="{{ old('city_name',$address->city_name ?? '') }}" {{ $describe('city_name') }}>@error('city_name')<div id="city_name-error" class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="col-md-4"><label class="form-label" for="state_name">State</label><input id="state_name" name="state_name" maxlength="150" class="form-control {{ $field('state_name') }}" value="{{ old('state_name',$address->state_name ?? '') }}" {{ $describe('state_name') }}>@error('state_name')<div id="state_name-error" class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="col-md-4"><label class="form-label" for="postal_code">PIN code</label><input id="postal_code" name="postal_code" inputmode="numeric" maxlength="20" class="form-control {{ $field('postal_code') }}" value="{{ old('postal_code',$address->postal_code ?? '') }}" {{ $describe('postal_code') }}>@error('postal_code')<div id="postal_code-error" class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="col-12 form-text mt-1">Fill in address line 1, city and state together. Leave all of them empty if you do not want to add an address now.</div>
    </div>

    <h2 class="h6 fw-bold text-navy mt-4 mb-3">Logo</h2>
    <div class="d-flex flex-wrap align-items-center gap-3">
        @if($logoUrl)<img src="{{ $logoUrl }}" alt="Your business logo" class="rounded border bg-white" style="width:72px;height:72px;object-fit:contain">@endif
        <div class="flex-grow-1">
            <label class="form-label" for="logo">{{ $logoUrl ? 'Change logo' : 'Upload logo' }}</label>
            <input id="logo" type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="form-control {{ $field('logo') }}" {{ $describe('logo') }}>
            <div class="form-text">JPG, PNG or WEBP picture, up to 5 MB. A square logo looks best.</div>
            @error('logo')<div id="logo-error" class="invalid-feedback d-block">{{ $message }}</div>@enderror
            @if($logoUrl)<div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="remove_logo" value="1" id="remove_logo"><label class="form-check-label small" for="remove_logo">Remove the logo</label></div>@endif
        </div>
    </div>

    <p class="small text-muted mt-4 mb-0"><span class="text-danger">*</span> Required</p>
    <button class="btn btn-navy mt-2">Save</button>
</form>
</div>
@endsection
