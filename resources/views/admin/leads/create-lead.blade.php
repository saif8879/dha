@php($editing=isset($lead))
@extends('layouts.admin')
@section('content')
<x-page-header :title="$editing ? 'Edit Lead' : 'Add Lead'" subtitle="Complete contact, requirement and sales context" :breadcrumbs="['Dashboard'=>'/admin/dashboard/owner-dashboard','Leads'=>'/admin/leads/lead-list',($editing ? 'Edit' : 'Add')=>'#']" />
<div class="card card-custom p-4"><form method="POST" action="{{ $editing ? route('admin.leads.edit-lead',$lead->id) : route('admin.leads.create-lead') }}">@csrf
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="row g-3">
<div class="col-md-6"><label class="form-label">First name <span class="text-danger">*</span></label><input name="first_name" pattern="[\p{L}\p{M} .'\-]+" class="form-control @error('first_name') is-invalid @enderror" value="{{ old('first_name',$lead->first_name ?? '') }}" required>@error('first_name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
<div class="col-md-6"><label class="form-label">Last name</label><input name="last_name" pattern="[\p{L}\p{M} .'\-]+" class="form-control" value="{{ old('last_name',$lead->last_name ?? '') }}"></div>
<div class="col-md-6"><label class="form-label">Email <span class="text-muted small">(optional)</span></label><input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email',$lead->email ?? '') }}">@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
<div class="col-md-2"><label class="form-label" for="lead-country">Country code</label><input id="lead-country" name="mobile_country_code" class="form-control" value="{{ old('mobile_country_code',$lead->mobile_country_code ?? '+91') }}"></div>
<div class="col-md-4"><label class="form-label" for="lead-mobile">Mobile <span class="text-danger">*</span></label><input id="lead-mobile" name="mobile" inputmode="numeric" maxlength="15" placeholder="10-digit number" data-saved="{{ $lead->mobile ?? '' }}" class="form-control @error('mobile') is-invalid @enderror" value="{{ old('mobile',$lead->mobile ?? '') }}" required>@error('mobile')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
<div class="col-md-6"><label class="form-label">Company</label><input name="company_name" class="form-control" value="{{ old('company_name',$lead->company_name ?? '') }}"></div>
<div class="col-md-6"><label class="form-label" for="lead-linkedin">LinkedIn profile <span class="text-muted small">(optional)</span></label><input id="lead-linkedin" type="url" name="linkedin_profile_url" maxlength="300" placeholder="https://www.linkedin.com/in/name" class="form-control @error('linkedin_profile_url') is-invalid @enderror" value="{{ old('linkedin_profile_url',$lead->linkedin_profile_url ?? '') }}">@error('linkedin_profile_url')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
<div class="col-md-3"><label class="form-label">Branch</label><select name="branch_id" class="form-select"><option value="">All branches</option>@foreach($branches as $branch)<option value="{{ $branch->id }}" @selected((string)old('branch_id',$lead->branch_id ?? '')===(string)$branch->id)>{{ $branch->name }}</option>@endforeach</select></div>
<div class="col-md-3"><label class="form-label">Priority *</label><select name="priority" class="form-select">@foreach(['LOW','NORMAL','HIGH','CRITICAL'] as $priority)<option @selected(old('priority',$lead->priority ?? 'NORMAL')===$priority)>{{ $priority }}</option>@endforeach</select></div>
<div class="col-md-4"><label class="form-label">Source</label><select name="source_id" class="form-select">@if($editing ? ! $sources->contains('id',$lead->source_id) : ! $manualSource)<option value="">{{ $editing ? ($lead->source_name ?: 'Not recorded') : 'Manual' }}</option>@endif @foreach($sources as $source)<option value="{{ $source->id }}" @selected((string)old('source_id',$editing ? $lead->source_id : (request('source') === 'linkedin' ? ($sources->firstWhere('code','linkedin')?->id ?? $manualSource) : $manualSource))===(string)$source->id)>{{ $source->name }}</option>@endforeach</select></div>
<div class="col-md-4"><label class="form-label">Status</label><select name="status_id" class="form-select">@foreach($statuses as $status)<option value="{{ $status->id }}" @selected((string)old('status_id',$lead->status_id ?? '')===(string)$status->id)>{{ $status->name }}</option>@endforeach</select></div>
<div class="col-md-2"><label class="form-label">Budget min</label><input type="number" min="0" step="0.01" name="budget_min" class="form-control" value="{{ old('budget_min',isset($lead)?$lead->budget_min_minor/100:'') }}"></div>
<div class="col-md-2"><label class="form-label">Budget max</label><input type="number" min="0" step="0.01" name="budget_max" class="form-control" value="{{ old('budget_max',isset($lead)?$lead->budget_max_minor/100:'') }}"></div>
<input type="hidden" name="currency" value="{{ old('currency',$lead->currency ?? 'INR') }}">
<div class="col-md-6"><label class="form-label">Location</label><input name="location" class="form-control" value="{{ old('location',$lead->location_text ?? '') }}"></div>
<div class="col-md-6"><label class="form-label">Expected purchase date</label><input type="date" min="{{ now()->toDateString() }}" name="expected_purchase_at" class="form-control" value="{{ old('expected_purchase_at',$lead->expected_purchase_at ?? '') }}"></div>
<div class="col-12"><label class="form-label">Requirement {{ $editing?'':'*' }}</label><textarea name="requirement" rows="4" class="form-control @error('requirement') is-invalid @enderror" {{ $editing?'':'required' }}>{{ old('requirement',$lead->requirement ?? '') }}</textarea>@error('requirement')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
</div><div class="mt-4 d-flex gap-2"><button class="btn btn-navy">{{ $editing?'Save Changes':'Create Lead' }}</button><a href="{{ route('admin.leads.lead-list') }}" class="btn btn-light">Cancel</a></div></form></div>
<script>
(function () {
    const mobile = document.getElementById('lead-mobile'), country = document.getElementById('lead-country');
    function check() {
        mobile.value = mobile.value.replace(/\D/g, '').slice(0, 15);
        const india = ['', '+91'].includes(country.value.trim());
        const valid = mobile.value === '' || mobile.value === mobile.dataset.saved || (india ? /^(91)?[0-9]{10}$/ : /^[0-9]{7,15}$/).test(mobile.value);
        mobile.setCustomValidity(valid ? '' : (india ? 'Enter a 10-digit mobile number.' : 'Enter a mobile number with 7 to 15 digits.'));
    }
    mobile.addEventListener('input', check);
    country.addEventListener('input', check);
})();
</script>
@endsection
