@extends('layouts.admin')
@section('content')
@php
    $creativeMeta = json_decode($creative->metadata ?? '{}', true) ?: [];
    $ctaLabels = ['GET_QUOTE' => 'Get quote', 'LEARN_MORE' => 'Learn more', 'SIGN_UP' => 'Sign up', 'SHOP_NOW' => 'Shop now'];
@endphp
<div class="mkt-page">
<x-page-header title="Ad text" :subtitle="$campaign->name.' · Step 3 of 4'"
    :breadcrumbs="['FB & Insta Ads' => route('admin.meta-ads.campaign-list'), $campaign->name => route('admin.meta-ads.create-edit-campaign', ['campaign' => $campaign->public_id]), 'Ad text' => '#']" />
@include('admin.meta-ads._nav')

<div class="mads-narrow mkt-gap">
@include('admin.meta-ads._stepper', ['step' => 3, 'campaign' => $campaign])

@if($errors->any())
    <div class="mkt-callout is-bad" role="alert">
        <i class="bi bi-exclamation-octagon" aria-hidden="true"></i>
        <div><strong>Please fix {{ $errors->count() === 1 ? 'this' : 'these' }} before you continue:</strong><ul class="mb-0 mt-1 ps-3">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    </div>
@endif

@if($pages->isEmpty())
    <div class="mkt-callout is-warn" role="status">
        <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 flex-grow-1">
            <span><strong>No Facebook Page found.</strong> The ad needs a Page from a connected Facebook account. Connect Facebook again and allow your Page.</span>
            <a href="{{ route('admin.meta-ads.social-accounts') }}" class="btn btn-outline-secondary btn-sm">Facebook &amp; Instagram accounts</a>
        </div>
    </div>
@endif

<div class="mkt-callout">
    <i class="bi bi-info-circle" aria-hidden="true"></i>
    <span>The ad text is saved in Dhanode (you will find it under Ad creatives). It is not sent to Meta yet.</span>
</div>

<form method="POST" action="{{ route('admin.meta-ads.wizard.creative.store', $campaign->public_id) }}" class="mkt-panel mads-form">@csrf
    <fieldset class="mkt-field-group">
        <legend class="mads-group-title">Ad and Page</legend>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="madsAdName">Ad name</label>
                <input @class(['form-control', 'is-invalid' => $errors->has('name')]) id="madsAdName" name="name" maxlength="255" required aria-describedby="madsAdNameHint" value="{{ old('name', $creative->name ?? '') }}">
                <div class="form-text" id="madsAdNameHint">Only you see this name.</div>
                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label" for="madsPage">Facebook Page</label>
                <select @class(['form-select', 'is-invalid' => $errors->has('page_id')]) id="madsPage" name="page_id" required>
                    <option value="">Choose a connected Page</option>
                    @foreach($pages as $page)
                        <option value="{{ $page['id'] }}" @selected(old('page_id', $creativeMeta['page_id'] ?? '') == $page['id'])>{{ $page['name'] }}</option>
                    @endforeach
                </select>
                @error('page_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
    </fieldset>

    <fieldset class="mkt-field-group">
        <legend class="mads-group-title">What people see</legend>
        <div class="row g-3">
            <div class="col-md-8">
                <label class="form-label" for="madsHeadline">Headline</label>
                <input @class(['form-control', 'is-invalid' => $errors->has('headline')]) id="madsHeadline" name="headline" maxlength="255" required value="{{ old('headline', $creative->headline ?? '') }}">
                @error('headline')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-4">
                <label class="form-label" for="madsCta">Button</label>
                <select @class(['form-select', 'is-invalid' => $errors->has('cta')]) id="madsCta" name="cta">
                    @foreach($ctaLabels as $cta => $ctaLabel)
                        <option value="{{ $cta }}" @selected(old('cta', $creative->call_to_action ?? '') === $cta)>{{ $ctaLabel }}</option>
                    @endforeach
                </select>
                @error('cta')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-12">
                <label class="form-label" for="madsPrimaryText">Main text</label>
                <textarea @class(['form-control', 'is-invalid' => $errors->has('primary_text')]) id="madsPrimaryText" rows="4" name="primary_text" maxlength="5000" required aria-describedby="madsPrimaryTextHint">{{ old('primary_text', $creative->primary_text ?? '') }}</textarea>
                <div class="form-text" id="madsPrimaryTextHint">The main message of your ad.</div>
                @error('primary_text')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label" for="madsDescription">Description <span class="mkt-muted fw-normal">(optional)</span></label>
                <input @class(['form-control', 'is-invalid' => $errors->has('description')]) id="madsDescription" name="description" maxlength="1000" value="{{ old('description', $creative->description ?? '') }}">
                @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label" for="madsDestination">Website link</label>
                <input @class(['form-control', 'is-invalid' => $errors->has('destination_url')]) id="madsDestination" type="url" name="destination_url" maxlength="500" required placeholder="https://" aria-describedby="madsDestinationHint" value="{{ old('destination_url', $creative->destination_url ?? '') }}">
                <div class="form-text" id="madsDestinationHint">Where the button takes people.</div>
                @error('destination_url')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
    </fieldset>

    <fieldset class="mkt-field-group">
        <legend class="mads-group-title">Product <span class="mkt-muted fw-normal">(optional)</span></legend>
        <p class="mads-group-hint">Only if you sell from a Meta catalog.</p>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="madsCatalog">Catalog</label>
                <select @class(['form-select', 'is-invalid' => $errors->has('catalog_id')]) id="madsCatalog" name="catalog_id">
                    <option value="">No catalog</option>
                    @foreach($catalogs as $catalog)
                        <option value="{{ $catalog['id'] }}" @selected(old('catalog_id', $creativeMeta['catalog_id'] ?? '') == $catalog['id'])>{{ $catalog['name'] }}</option>
                    @endforeach
                </select>
                @error('catalog_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label" for="madsProduct">Product</label>
                <select @class(['form-select', 'is-invalid' => $errors->has('product_id')]) id="madsProduct" name="product_id">
                    <option value="">No product</option>
                    @foreach($catalogs as $catalog)
                        @foreach(($catalog['products']['data'] ?? []) as $product)
                            <option value="{{ $product['id'] }}" @selected(old('product_id', $creativeMeta['product_id'] ?? '') == $product['id'])>{{ $product['name'] }} · {{ $catalog['name'] }}</option>
                        @endforeach
                    @endforeach
                </select>
                @error('product_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
    </fieldset>

    <div class="mkt-panel-foot">
        <a class="btn btn-light border" href="{{ route('admin.meta-ads.wizard.ad-set', $campaign->public_id) }}"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back</a>
        <button type="submit" class="btn btn-primary ms-auto">Save &amp; review</button>
    </div>
</form>
</div>
</div>
@endsection
