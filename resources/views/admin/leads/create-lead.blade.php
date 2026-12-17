@php
    $editing = isset($lead);
    $today = now('Asia/Kolkata');
    $savedDate = $editing && $lead->expected_purchase_at ? substr((string) $lead->expected_purchase_at, 0, 10) : '';
    // Saved in paise; an empty budget stays empty instead of showing 0.
    $money = fn ($minor) => $minor !== null && $minor !== '' ? ((int) $minor) / 100 : '';
@endphp
@extends('layouts.admin')
@section('content')
<x-page-header :title="$editing ? 'Edit Lead' : 'Add Lead'" subtitle="Contact details, what they need and where the lead came from" :breadcrumbs="['Dashboard'=>'/admin/dashboard/owner-dashboard','Leads'=>'/admin/leads/lead-list',($editing ? 'Edit' : 'Add')=>'#']" />
{{-- novalidate: the browser's own pop-up messages (in US date format) are replaced by the messages under each field. --}}
<div class="card card-custom p-4"><form id="lead-form" method="POST" action="{{ $editing ? route('admin.leads.edit-lead',$lead->id) : route('admin.leads.create-lead') }}" novalidate>@csrf
@if($errors->any())<div class="alert alert-danger" role="alert">Please check the {{ $errors->count() === 1 ? 'field' : 'fields' }} marked in red.</div>@endif
<div class="row g-3">
<div class="col-md-6"><label class="form-label" for="lead-first">First name <span class="text-danger">*</span></label><input id="lead-first" name="first_name" maxlength="100" class="form-control @error('first_name') is-invalid @enderror" value="{{ old('first_name',$lead->first_name ?? '') }}" required data-required="Enter the first name."><div class="invalid-feedback">@error('first_name'){{ $message }}@enderror</div></div>
<div class="col-md-6"><label class="form-label" for="lead-last">Last name</label><input id="lead-last" name="last_name" maxlength="100" class="form-control @error('last_name') is-invalid @enderror" value="{{ old('last_name',$lead->last_name ?? '') }}"><div class="invalid-feedback">@error('last_name'){{ $message }}@enderror</div></div>
<div class="col-md-6"><label class="form-label" for="lead-email">Email <span class="text-muted small">(optional)</span></label><input id="lead-email" type="email" name="email" maxlength="190" class="form-control @error('email') is-invalid @enderror" value="{{ old('email',$lead->email ?? '') }}"><div class="invalid-feedback">@error('email'){{ $message }}@enderror</div></div>
<div class="col-md-2"><label class="form-label" for="lead-country">Country code</label><input id="lead-country" name="mobile_country_code" maxlength="5" class="form-control @error('mobile_country_code') is-invalid @enderror" value="{{ old('mobile_country_code',$lead->mobile_country_code ?? '+91') }}"><div class="invalid-feedback">@error('mobile_country_code'){{ $message }}@enderror</div></div>
<div class="col-md-4"><label class="form-label" for="lead-mobile">Mobile <span class="text-danger">*</span></label><input id="lead-mobile" name="mobile" inputmode="numeric" maxlength="15" placeholder="10-digit number" data-saved="{{ $lead->mobile ?? '' }}" class="form-control @error('mobile') is-invalid @enderror" value="{{ old('mobile',$lead->mobile ?? '') }}" required data-required="Enter the mobile number."><div class="invalid-feedback">@error('mobile'){{ $message }}@enderror</div></div>
<div class="col-md-6"><label class="form-label" for="lead-company">Company</label><input id="lead-company" name="company_name" maxlength="190" class="form-control @error('company_name') is-invalid @enderror" value="{{ old('company_name',$lead->company_name ?? '') }}"><div class="invalid-feedback">@error('company_name'){{ $message }}@enderror</div></div>
<div class="col-md-6"><label class="form-label" for="lead-linkedin">LinkedIn profile <span class="text-muted small">(optional)</span></label><input id="lead-linkedin" type="url" name="linkedin_profile_url" maxlength="300" placeholder="https://www.linkedin.com/in/name" class="form-control @error('linkedin_profile_url') is-invalid @enderror" value="{{ old('linkedin_profile_url',$lead->linkedin_profile_url ?? '') }}"><div class="invalid-feedback">@error('linkedin_profile_url'){{ $message }}@enderror</div></div>
{{-- The branch box is only shown to a business that has branches. --}}
@if($branches->isNotEmpty())
<div class="col-md-3"><label class="form-label" for="lead-branch">Branch</label><select id="lead-branch" name="branch_id" class="form-select @error('branch_id') is-invalid @enderror"><option value="">All branches</option>@foreach($branches as $branch)<option value="{{ $branch->id }}" @selected((string)old('branch_id',$lead->branch_id ?? '')===(string)$branch->id)>{{ $branch->name }}</option>@endforeach</select><div class="invalid-feedback">@error('branch_id'){{ $message }}@enderror</div></div>
@endif
<div class="col-md-3"><label class="form-label" for="lead-priority">Priority <span class="text-danger">*</span></label><select id="lead-priority" name="priority" class="form-select @error('priority') is-invalid @enderror">@foreach(\App\Services\Crm\LeadCatalog::PRIORITIES as $value=>$label)<option value="{{ $value }}" @selected(strtoupper((string) old('priority',$lead->priority ?? 'NORMAL'))===$value)>{{ $label }}</option>@endforeach</select><div class="invalid-feedback">@error('priority'){{ $message }}@enderror</div></div>
<div class="col-md-{{ $branches->isNotEmpty() ? 3 : 4 }}"><label class="form-label" for="lead-source">Source</label><select id="lead-source" name="source_id" class="form-select @error('source_id') is-invalid @enderror">@if($editing ? ! $sources->contains('id',$lead->source_id) : ! $manualSource)<option value="">{{ $editing ? ($lead->source_name ?: 'Not recorded') : 'Manual' }}</option>@endif @foreach($sources as $source)<option value="{{ $source->id }}" @selected((string)old('source_id',$editing ? $lead->source_id : (request('source') === 'linkedin' ? ($sources->firstWhere('code','linkedin')?->id ?? $manualSource) : $manualSource))===(string)$source->id)>{{ $source->name }}</option>@endforeach</select><div class="invalid-feedback">@error('source_id'){{ $message }}@enderror</div></div>
<div class="col-md-{{ $branches->isNotEmpty() ? 3 : 5 }}"><label class="form-label" for="lead-status">Stage</label><select id="lead-status" name="status_id" class="form-select @error('status_id') is-invalid @enderror">@foreach($statuses as $status)<option value="{{ $status->id }}" @selected((string)old('status_id',$lead->status_id ?? '')===(string)$status->id)>{{ $status->name }}</option>@endforeach</select><div class="invalid-feedback">@error('status_id'){{ $message }}@enderror</div></div>
<div class="col-md-3"><label class="form-label" for="lead-budget-min">Minimum budget (₹)</label><input id="lead-budget-min" type="number" min="0" step="0.01" inputmode="decimal" name="budget_min" placeholder="50000" class="form-control @error('budget_min') is-invalid @enderror" value="{{ old('budget_min',$editing ? $money($lead->budget_min_minor) : '') }}"><div class="invalid-feedback">@error('budget_min'){{ $message }}@enderror</div></div>
<div class="col-md-3"><label class="form-label" for="lead-budget-max">Maximum budget (₹)</label><input id="lead-budget-max" type="number" min="0" step="0.01" inputmode="decimal" name="budget_max" placeholder="100000" class="form-control @error('budget_max') is-invalid @enderror" value="{{ old('budget_max',$editing ? $money($lead->budget_max_minor) : '') }}"><div class="invalid-feedback">@error('budget_max'){{ $message }}@enderror</div></div>
<input type="hidden" name="currency" value="{{ old('currency',$lead->currency ?? 'INR') }}">
<div class="col-md-6"><label class="form-label" for="lead-location">Location</label><input id="lead-location" name="location" maxlength="255" class="form-control @error('location') is-invalid @enderror" value="{{ old('location',$lead->location_text ?? '') }}"><div class="invalid-feedback">@error('location'){{ $message }}@enderror</div></div>
<div class="col-md-6"><label class="form-label" for="lead-purchase">Expected purchase date</label><input id="lead-purchase" type="date" name="expected_purchase_at" data-today="{{ $today->toDateString() }}" data-today-label="{{ $today->format('d M Y') }}" data-saved="{{ $savedDate }}" class="form-control @error('expected_purchase_at') is-invalid @enderror" value="{{ old('expected_purchase_at',$savedDate) }}"><div class="invalid-feedback">@error('expected_purchase_at'){{ $message }}@enderror</div></div>
<div class="col-12"><label class="form-label" for="lead-requirement">Requirement <span class="text-danger">*</span></label><textarea id="lead-requirement" name="requirement" rows="4" maxlength="5000" placeholder="What is the customer looking for?" class="form-control @error('requirement') is-invalid @enderror" required data-required="Write what the customer is looking for.">{{ old('requirement',$lead->requirement ?? '') }}</textarea><div class="invalid-feedback">@error('requirement'){{ $message }}@enderror</div></div>
</div><div class="mt-4 d-flex gap-2"><button class="btn btn-navy">{{ $editing?'Save Changes':'Create Lead' }}</button><a href="{{ route('admin.leads.lead-list') }}" class="btn btn-light">Cancel</a></div></form></div>
<script>
(function () {
    // Quick checks before sending. The server checks everything again and shows the same messages.
    const form = document.getElementById('lead-form');
    const field = id => document.getElementById(id);
    const mobile = field('lead-mobile'), country = field('lead-country');
    function mark(input, message) {
        input.classList.toggle('is-invalid', Boolean(message));
        if (message) {
            input.parentElement.querySelector('.invalid-feedback').textContent = message;
        }
        return message ? input : null;
    }
    mobile.addEventListener('input', function () {
        mobile.value = mobile.value.replace(/\D/g, '').slice(0, 15);
    });
    form.addEventListener('submit', function (event) {
        const problems = [];
        const check = (input, message) => { const bad = mark(input, message); if (bad) problems.push(bad); };
        form.querySelectorAll('[data-required]').forEach(input => check(input, input.value.trim() === '' ? input.dataset.required : ''));
        if (mobile.value !== '') {
            const india = ['', '+91', '91'].includes(country.value.trim());
            const valid = mobile.value === mobile.dataset.saved || (india ? /^(91)?[0-9]{10}$/ : /^[0-9]{7,15}$/).test(mobile.value);
            check(mobile, valid ? '' : (india ? 'Enter a 10-digit mobile number.' : 'Enter a mobile number with 7 to 15 digits.'));
        }
        const email = field('lead-email');
        check(email, email.value.trim() === '' || /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim()) ? '' : 'Enter a valid email address, like name@example.com.');
        const min = field('lead-budget-min'), max = field('lead-budget-max');
        check(min, min.value !== '' && Number(min.value) < 0 ? 'The budget cannot be less than 0.' : '');
        check(max, min.value !== '' && max.value !== '' && Number(max.value) < Number(min.value) ? 'Maximum budget must be the same as or more than the minimum budget.' : '');
        const date = field('lead-purchase');
        check(date, date.value !== '' && date.value !== date.dataset.saved && date.value < date.dataset.today
            ? 'Expected purchase date cannot be in the past. Choose ' + date.dataset.todayLabel + ' or a later date.' : '');
        if (problems.length) {
            event.preventDefault();
            problems[0].focus();
        }
    });
})();
</script>
@endsection
