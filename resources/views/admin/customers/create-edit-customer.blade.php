@php($editing=isset($customer))
@extends('layouts.admin')
@section('content')
<x-page-header :title="$editing ? 'Edit Customer' : 'Add Customer'" subtitle="Validated customer contact and lifecycle details" :breadcrumbs="['Dashboard'=>'/admin/dashboard/owner-dashboard','Customers'=>route('admin.customers.customer-list'),($editing?'Edit':'Add')=>'#']" />
<div class="card card-custom p-4"><form method="POST" action="{{ $editing ? route('admin.customers.update',$customer->id) : route('admin.customers.store') }}">@csrf @if($editing)@method('PUT')@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="row g-3"><div class="col-md-6"><label class="form-label">First name <span class="text-danger">*</span></label><input name="first_name" maxlength="100" pattern="[\p{L}\p{M} .'\-]+" class="form-control" value="{{ old('first_name',$customer->first_name ?? '') }}" required></div><div class="col-md-6"><label class="form-label">Last name</label><input name="last_name" maxlength="100" pattern="[\p{L}\p{M} .'\-]+" class="form-control" value="{{ old('last_name',$customer->last_name ?? '') }}"></div>
<div class="col-md-6"><label class="form-label">Email</label><input type="email" name="email" maxlength="190" class="form-control" value="{{ old('email',$customer->email ?? '') }}"></div><div class="col-md-6"><label class="form-label" for="customer-linkedin">LinkedIn profile <span class="text-muted small">(optional)</span></label><input id="customer-linkedin" type="url" name="linkedin_profile_url" maxlength="300" placeholder="https://www.linkedin.com/in/name" class="form-control" value="{{ old('linkedin_profile_url',$customer->linkedin_profile_url ?? '') }}"></div><div class="col-md-2"><label class="form-label" for="customer-country">Country code</label><input id="customer-country" name="mobile_country_code" pattern="\+[1-9][0-9]{0,3}" class="form-control" value="{{ old('mobile_country_code',$customer->mobile_country_code ?? '+91') }}"></div><div class="col-md-4"><label class="form-label" for="customer-mobile">Mobile <span class="text-danger">*</span></label><input id="customer-mobile" name="mobile" inputmode="numeric" maxlength="15" placeholder="10-digit number" data-saved="{{ $customer->mobile ?? '' }}" class="form-control" value="{{ old('mobile',$customer->mobile ?? '') }}" required></div>
<div class="col-md-6"><label class="form-label">Lifecycle status <span class="text-danger">*</span></label><select name="lifecycle_status" class="form-select" required>@foreach(['active'=>'Active','inactive'=>'Inactive','at_risk'=>'At risk','blocked'=>'Blocked'] as $value=>$label)<option value="{{ $value }}" @selected(old('lifecycle_status',$customer->lifecycle_status ?? 'active')===$value)>{{ $label }}</option>@endforeach</select></div><div class="col-md-6 d-flex align-items-end"><div class="form-check mb-2"><input type="hidden" name="whatsapp_opt_in" value="0"><input class="form-check-input" type="checkbox" name="whatsapp_opt_in" value="1" id="whatsapp_opt_in" @checked(old('whatsapp_opt_in',$customer->whatsapp_opt_in ?? false))><label class="form-check-label" for="whatsapp_opt_in">Customer opted in to WhatsApp</label></div></div>
<div class="col-12"><label class="form-label">Address</label><textarea name="address" rows="3" maxlength="2000" class="form-control">{{ old('address',$customer->address ?? '') }}</textarea></div></div>
<div class="mt-4 d-flex gap-2"><button class="btn btn-navy"><i class="bi bi-check-lg me-1"></i>{{ $editing?'Save Changes':'Create Customer' }}</button><a href="{{ route('admin.customers.customer-list') }}" class="btn btn-light">Cancel</a></div></form></div>
<script>
(function () {
    const mobile = document.getElementById('customer-mobile'), country = document.getElementById('customer-country');
    function check() {
        mobile.value = mobile.value.replace(/\D/g, '').slice(0, 15);
        const india = ['', '+91'].includes(country.value.trim());
        const valid = mobile.value === '' || mobile.value === mobile.dataset.saved || (india ? /^[0-9]{10}$/ : /^[0-9]{7,15}$/).test(mobile.value);
        mobile.setCustomValidity(valid ? '' : (india ? 'Enter a 10-digit mobile number.' : 'Enter a mobile number with 7 to 15 digits.'));
    }
    mobile.addEventListener('input', check);
    country.addEventListener('input', check);
})();
</script>
@endsection
