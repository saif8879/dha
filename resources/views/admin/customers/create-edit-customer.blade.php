@php($editing=isset($customer))
@php($countryCode = old('mobile_country_code', $customer->mobile_country_code ?? '+91'))
@extends('layouts.admin')
@section('content')
<x-page-header :title="$editing ? 'Edit Customer' : 'Add Customer'" subtitle="Name, contact details and status of the customer" :breadcrumbs="['Dashboard'=>'/admin/dashboard/owner-dashboard','Customers'=>route('admin.customers.customer-list'),($editing?'Edit':'Add')=>'#']" />
<div class="card card-custom p-4"><form method="POST" action="{{ $editing ? route('admin.customers.update',$customer->id) : route('admin.customers.store') }}">@csrf @if($editing)@method('PUT')@endif
{{-- Each problem is shown in red under its own box. --}}
@if($errors->any())<div class="alert alert-danger" role="alert"><i class="bi bi-exclamation-circle me-1"></i>Please fix the {{ $errors->count() === 1 ? 'box' : 'boxes' }} marked in red below.</div>@endif
<div class="row g-3">
<div class="col-md-6"><label class="form-label" for="customer-first-name">First name <span class="text-danger">*</span></label><input id="customer-first-name" name="first_name" maxlength="100" pattern="[\p{L}\p{M} .'\-]+" class="form-control @error('first_name') is-invalid @enderror" value="{{ old('first_name',$customer->first_name ?? '') }}" required @error('first_name') aria-invalid="true" aria-describedby="first_name-error" @enderror>@error('first_name')<div class="invalid-feedback" id="first_name-error">{{ $message }}</div>@enderror</div>
<div class="col-md-6"><label class="form-label" for="customer-last-name">Last name</label><input id="customer-last-name" name="last_name" maxlength="100" pattern="[\p{L}\p{M} .'\-]+" class="form-control @error('last_name') is-invalid @enderror" value="{{ old('last_name',$customer->last_name ?? '') }}" @error('last_name') aria-invalid="true" aria-describedby="last_name-error" @enderror>@error('last_name')<div class="invalid-feedback" id="last_name-error">{{ $message }}</div>@enderror</div>
<div class="col-md-6"><label class="form-label" for="customer-email">Email</label><input id="customer-email" type="email" name="email" maxlength="190" class="form-control @error('email') is-invalid @enderror" value="{{ old('email',$customer->email ?? '') }}" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>@error('email')<div class="invalid-feedback" id="email-error">{{ $message }}</div>@enderror</div>
<div class="col-md-6"><label class="form-label" for="customer-linkedin">LinkedIn profile <span class="text-muted small">(optional)</span></label><input id="customer-linkedin" type="url" name="linkedin_profile_url" maxlength="300" placeholder="https://www.linkedin.com/in/name" class="form-control @error('linkedin_profile_url') is-invalid @enderror" value="{{ old('linkedin_profile_url',$customer->linkedin_profile_url ?? '') }}" @error('linkedin_profile_url') aria-invalid="true" aria-describedby="linkedin_profile_url-error" @enderror>@error('linkedin_profile_url')<div class="invalid-feedback" id="linkedin_profile_url-error">{{ $message }}</div>@enderror</div>
<div class="col-md-2"><label class="form-label" for="customer-country">Country code</label><input id="customer-country" name="mobile_country_code" list="customer-country-codes" pattern="\+[1-9][0-9]{0,3}" class="form-control @error('mobile_country_code') is-invalid @enderror" value="{{ $countryCode }}" @error('mobile_country_code') aria-invalid="true" aria-describedby="mobile_country_code-error" @enderror>@error('mobile_country_code')<div class="invalid-feedback" id="mobile_country_code-error">{{ $message }}</div>@enderror
<datalist id="customer-country-codes"><option value="+91">India</option><option value="+971">UAE</option><option value="+966">Saudi Arabia</option><option value="+974">Qatar</option><option value="+968">Oman</option><option value="+965">Kuwait</option><option value="+973">Bahrain</option><option value="+65">Singapore</option><option value="+44">United Kingdom</option><option value="+1">USA / Canada</option><option value="+61">Australia</option><option value="+977">Nepal</option></datalist></div>
<div class="col-md-4"><label class="form-label" for="customer-mobile">Mobile <span class="text-danger">*</span></label><input id="customer-mobile" name="mobile" inputmode="numeric" maxlength="15" placeholder="{{ \App\Rules\MobileNumber::hint($countryCode) }}" data-saved="{{ $customer->mobile ?? '' }}" class="form-control @error('mobile') is-invalid @enderror" value="{{ old('mobile',$customer->mobile ?? '') }}" required aria-describedby="customer-mobile-hint{{ $errors->has('mobile') ? ' mobile-error' : '' }}" @error('mobile') aria-invalid="true" @enderror>@error('mobile')<div class="invalid-feedback" id="mobile-error">{{ $message }}</div>@enderror<div class="form-text" id="customer-mobile-hint">{{ \App\Rules\MobileNumber::hint($countryCode) }}, without the country code</div></div>
<div class="col-md-6"><label class="form-label" for="customer-status">Status <span class="text-danger">*</span></label><select id="customer-status" name="lifecycle_status" class="form-select @error('lifecycle_status') is-invalid @enderror" required>@foreach(\App\Support\CustomerStatus::LABELS as $value=>$label)<option value="{{ $value }}" @selected(old('lifecycle_status',$customer->lifecycle_status ?? 'active')===$value)>{{ $label }}</option>@endforeach</select>@error('lifecycle_status')<div class="invalid-feedback">{{ $message }}</div>@enderror</div><div class="col-md-6 d-flex align-items-end"><div class="form-check mb-2"><input type="hidden" name="whatsapp_opt_in" value="0"><input class="form-check-input" type="checkbox" name="whatsapp_opt_in" value="1" id="whatsapp_opt_in" @checked(old('whatsapp_opt_in',$customer->whatsapp_opt_in ?? false))><label class="form-check-label" for="whatsapp_opt_in">Customer opted in to WhatsApp</label></div></div>
<div class="col-12"><label class="form-label" for="customer-address">Address</label><textarea id="customer-address" name="address" rows="3" maxlength="2000" class="form-control @error('address') is-invalid @enderror" @error('address') aria-invalid="true" aria-describedby="address-error" @enderror>{{ old('address',$customer->address ?? '') }}</textarea>@error('address')<div class="invalid-feedback" id="address-error">{{ $message }}</div>@enderror</div></div>
<div class="mt-4 d-flex gap-2"><button class="btn btn-navy"><i class="bi bi-check-lg me-1"></i>{{ $editing?'Save Changes':'Create Customer' }}</button><a href="{{ route('admin.customers.customer-list') }}" class="btn btn-light">Cancel</a></div></form></div>
<script>
(function () {
    // Digits needed for each country code. The server checks the same list (App\Rules\MobileNumber).
    const digitsFor = @json(\App\Rules\MobileNumber::DIGITS);
    const mobile = document.getElementById('customer-mobile'), country = document.getElementById('customer-country'), hint = document.getElementById('customer-mobile-hint');
    function digits() {
        const code = country.value.trim().replace(/^\+?/, '+');
        return digitsFor[code === '+' ? '+91' : code] || null;
    }
    function check() {
        mobile.value = mobile.value.replace(/\D/g, '').slice(0, 15);
        const need = digits();
        const text = need ? need + '-digit number' : 'Mobile number without the country code';
        mobile.placeholder = text;
        hint.textContent = need ? text + ', without the country code' : text;
        const valid = mobile.value === '' || mobile.value === mobile.dataset.saved || (need ? new RegExp('^[0-9]{' + need + '}$') : /^[0-9]{7,15}$/).test(mobile.value);
        mobile.setCustomValidity(valid ? '' : (need ? 'Enter a ' + need + '-digit mobile number.' : 'Enter a mobile number with 7 to 15 digits.'));
    }
    mobile.addEventListener('input', check);
    country.addEventListener('input', check);
    check();
})();
</script>
@endsection
