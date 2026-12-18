@extends('layouts.admin')
@section('content')
@php
    $target = json_decode($adSet->targeting ?? '{}', true) ?: [];
    $budgetCurrency = $campaign->currency ?: null;
@endphp
<div class="mkt-page">
<x-page-header title="Audience & budget" :subtitle="$campaign->name.' · Step 2 of 4'"
    :breadcrumbs="['FB & Insta Ads' => route('admin.meta-ads.campaign-list'), $campaign->name => route('admin.meta-ads.create-edit-campaign', ['campaign' => $campaign->public_id]), 'Audience & budget' => '#']" />
@include('admin.meta-ads._nav')

<div class="mads-narrow mkt-gap">
@include('admin.meta-ads._stepper', ['step' => 2, 'campaign' => $campaign])

@if($errors->any())
    <div class="mkt-callout is-bad" role="alert">
        <i class="bi bi-exclamation-octagon" aria-hidden="true"></i>
        <div><strong>Please fix {{ $errors->count() === 1 ? 'this' : 'these' }} before you continue:</strong><ul class="mb-0 mt-1 ps-3">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    </div>
@endif

<div class="mkt-callout">
    <i class="bi bi-info-circle" aria-hidden="true"></i>
    <span>The audience and budget are saved in Dhanode as your plan. They are not sent to Meta yet, so set them again in Meta Ads Manager.</span>
</div>

<form method="POST" action="{{ route('admin.meta-ads.wizard.ad-set.store', $campaign->public_id) }}" class="mkt-panel mads-form">@csrf
    <fieldset class="mkt-field-group">
        <legend class="mads-group-title">Ad set</legend>
        <p class="mads-group-hint">A name you will recognise, and what Meta should try to get for you.</p>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="madsAdSetName">Ad set name</label>
                <input @class(['form-control', 'is-invalid' => $errors->has('name')]) id="madsAdSetName" name="name" maxlength="255" required value="{{ old('name', $adSet->name ?? '') }}">
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label" for="madsOptimization">Optimise for</label>
                <select @class(['form-select', 'is-invalid' => $errors->has('optimization_goal')]) id="madsOptimization" name="optimization_goal">
                    @foreach(['LEAD_GENERATION' => 'Lead generation', 'LINK_CLICKS' => 'Link clicks', 'CONVERSIONS' => 'Conversions'] as $goal => $goalLabel)
                        <option value="{{ $goal }}" @selected(old('optimization_goal', $adSet->optimization_goal ?? 'LEAD_GENERATION') === $goal)>{{ $goalLabel }}</option>
                    @endforeach
                </select>
                @error('optimization_goal')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
    </fieldset>

    <fieldset class="mkt-field-group">
        <legend class="mads-group-title">Audience</legend>
        <p class="mads-group-hint">Who should see the ads.</p>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="madsLocations">Locations</label>
                <input @class(['form-control', 'is-invalid' => $errors->has('location')]) id="madsLocations" name="location" maxlength="255" required aria-describedby="madsLocationsHint"
                    value="{{ old('location', implode(', ', (array) ($target['locations'] ?? []))) }}">
                <div class="form-text" id="madsLocationsHint">Cities, states or countries, separated by commas. Example: Mumbai, Pune.</div>
                @error('location')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label" for="madsMinAge">Minimum age</label>
                <input @class(['form-control', 'is-invalid' => $errors->has('min_age')]) id="madsMinAge" type="number" min="13" max="65" name="min_age" value="{{ old('min_age', $target['age_min'] ?? 18) }}">
                @error('min_age')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-6 col-md-3">
                <label class="form-label" for="madsMaxAge">Maximum age</label>
                <input @class(['form-control', 'is-invalid' => $errors->has('max_age')]) id="madsMaxAge" type="number" min="13" max="65" name="max_age" value="{{ old('max_age', $target['age_max'] ?? 65) }}">
                @error('max_age')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <label class="form-label" for="madsInterests">Interests <span class="mkt-muted fw-normal">(optional)</span></label>
                <input @class(['form-control', 'is-invalid' => $errors->has('interests')]) id="madsInterests" name="interests" maxlength="1000" aria-describedby="madsInterestsHint"
                    value="{{ old('interests', implode(', ', (array) ($target['interests'] ?? []))) }}">
                <div class="form-text" id="madsInterestsHint">Separated by commas. Example: home decor, interior design.</div>
                @error('interests')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
    </fieldset>

    <fieldset class="mkt-field-group">
        <legend class="mads-group-title">Budget</legend>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="madsAdSetBudget">Ad set budget</label>
                <div @class(['input-group', 'has-validation' => $errors->has('budget')])>
                    <span class="input-group-text" id="madsAdSetCurrency">{{ $budgetCurrency ?: 'Currency' }}</span>
                    <input @class(['form-control', 'is-invalid' => $errors->has('budget')]) id="madsAdSetBudget" type="number" min="100" name="budget" aria-describedby="madsAdSetCurrency madsAdSetBudgetHint"
                        value="{{ old('budget', $adSet ? ((int) $adSet->budget_minor / 100) : 1500) }}">
                    @error('budget')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-text" id="madsAdSetBudgetHint">In your ad account's currency. At least 100.</div>
            </div>
        </div>
    </fieldset>

    <div class="mkt-panel-foot">
        <a class="btn btn-light border" href="{{ route('admin.meta-ads.create-edit-campaign', ['campaign' => $campaign->public_id]) }}"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back</a>
        <button type="submit" class="btn btn-primary ms-auto">Save &amp; continue</button>
    </div>
</form>
</div>
</div>
@endsection
