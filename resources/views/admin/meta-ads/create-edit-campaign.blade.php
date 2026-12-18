@extends('layouts.admin')
@section('content')
@php
    $campaign ??= null;
    $selectedAccountId = old('ad_account_id', $campaign->ad_account_id ?? null);
    $selectedAccount = $adAccounts->firstWhere('id', $selectedAccountId);
    $accountCurrencies = $adAccounts->pluck('currency')->filter()->unique();
    $budgetCurrency = $selectedAccount->currency ?? ($campaign->currency ?? ($accountCurrencies->count() === 1 ? $accountCurrencies->first() : null));
    $savedPlatforms = old('platforms', json_decode($campaign->metadata ?? '{}', true)['platforms'] ?? ['facebook', 'instagram']);
@endphp
<div class="mkt-page">
<x-page-header :title="$campaign ? 'Edit campaign' : 'New campaign'" :subtitle="$campaign ? $campaign->name.' · Step 1 of 4' : 'Step 1 of 4. Your draft is saved, so you can finish it later.'"
    :breadcrumbs="['FB & Insta Ads' => route('admin.meta-ads.campaign-list'), ($campaign ? 'Edit campaign' : 'New campaign') => '#']" />
@include('admin.meta-ads._nav')

<div class="mads-narrow mkt-gap">
@include('admin.meta-ads._stepper', ['step' => 1, 'campaign' => $campaign])

@if($adAccounts->isEmpty())
    <div class="mkt-callout is-warn" data-meta-connect-banner role="status">
        <i class="bi bi-exclamation-triangle" aria-hidden="true"></i>
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 flex-grow-1">
            <span><strong>No active ad account.</strong> Connect Facebook and choose an active ad account before you create a campaign.</span>
            <span class="d-flex flex-wrap gap-2">
                <a href="{{ route('admin.meta-ads.connect-facebook-instagram') }}" class="btn btn-primary btn-sm"><i class="bi bi-facebook me-1" aria-hidden="true"></i>Connect Facebook</a>
                <a href="{{ route('admin.meta-ads.ad-accounts') }}" class="btn btn-outline-secondary btn-sm">See ad accounts</a>
            </span>
        </div>
    </div>
@endif

@if($errors->any())
    <div class="mkt-callout is-bad" role="alert">
        <i class="bi bi-exclamation-octagon" aria-hidden="true"></i>
        <div><strong>Please fix {{ $errors->count() === 1 ? 'this' : 'these' }} before you continue:</strong><ul class="mb-0 mt-1 ps-3">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    </div>
@endif

<div class="mkt-callout">
    <i class="bi bi-info-circle" aria-hidden="true"></i>
    <span>Meta receives only the campaign name and goal, as a paused campaign. Budget, dates and placements are saved in Dhanode for your plan; you set them again in Meta Ads Manager.</span>
</div>

<form method="POST" action="{{ route('admin.meta-ads.wizard.campaign.store') }}" class="mkt-panel mads-form">@csrf
    <input type="hidden" name="campaign" value="{{ old('campaign', $campaign->public_id ?? '') }}">

    <fieldset class="mkt-field-group">
        <legend class="mads-group-title">Campaign</legend>
        <p class="mads-group-hint">Choose the Facebook ad account the campaign belongs to and what you want from it.</p>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="madsAdAccount">Ad account</label>
                <select @class(['form-select', 'is-invalid' => $errors->has('ad_account_id')]) id="madsAdAccount" name="ad_account_id" required @error('ad_account_id') aria-describedby="madsAdAccountError" @enderror>
                    <option value="">Choose an ad account</option>
                    @foreach($adAccounts as $a)
                        <option value="{{ $a->id }}" data-currency="{{ $a->currency }}" @selected($selectedAccountId == $a->id)>{{ $a->name }} ({{ $a->provider_ad_account_id }}){{ $a->currency ? ' · '.$a->currency : '' }}</option>
                    @endforeach
                </select>
                @error('ad_account_id')<div class="invalid-feedback" id="madsAdAccountError">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label" for="madsCampaignName">Campaign name</label>
                <input @class(['form-control', 'is-invalid' => $errors->has('name')]) id="madsCampaignName" name="name" maxlength="255" required value="{{ old('name', $campaign->name ?? '') }}" @error('name') aria-describedby="madsCampaignNameError" @enderror>
                @error('name')<div class="invalid-feedback" id="madsCampaignNameError">{{ $message }}</div>@enderror
            </div>
            <div class="col-md-6">
                <label class="form-label" for="madsObjective">Goal</label>
                <select @class(['form-select', 'is-invalid' => $errors->has('objective')]) id="madsObjective" name="objective" aria-describedby="madsObjectiveHint">
                    @foreach(['OUTCOME_LEADS' => 'Leads', 'OUTCOME_TRAFFIC' => 'Traffic', 'OUTCOME_SALES' => 'Sales'] as $v => $l)
                        <option value="{{ $v }}" @selected(old('objective', $campaign->objective ?? 'OUTCOME_LEADS') === $v)>{{ $l }}</option>
                    @endforeach
                </select>
                <div class="form-text" id="madsObjectiveHint">Leads: people fill a form. Traffic: visits to your website. Sales: purchases.</div>
                @error('objective')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
    </fieldset>

    <fieldset class="mkt-field-group">
        <legend class="mads-group-title">Budget and dates</legend>
        <p class="mads-group-hint">Saved with your draft in Dhanode.</p>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="madsDailyBudget">Daily budget</label>
                <div @class(['input-group', 'has-validation' => $errors->has('daily_budget')])>
                    <span class="input-group-text" id="madsBudgetCurrency">{{ $budgetCurrency ?: 'Currency' }}</span>
                    <input @class(['form-control', 'is-invalid' => $errors->has('daily_budget')]) id="madsDailyBudget" type="number" min="100" step=".01" name="daily_budget" required
                        value="{{ old('daily_budget', $campaign ? ((int) $campaign->daily_budget_minor / 100) : 1500) }}" aria-describedby="madsBudgetCurrency madsDailyBudgetHint">
                    @error('daily_budget')<div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="form-text" id="madsDailyBudgetHint">In your ad account's currency. At least 100.</div>
            </div>
            <div class="col-sm-6 col-md-3">
                <label class="form-label" for="madsStartsAt">Starts <span class="mkt-muted fw-normal">(optional)</span></label>
                <input @class(['form-control', 'is-invalid' => $errors->has('starts_at')]) id="madsStartsAt" type="date" name="starts_at" value="{{ old('starts_at', $campaign->starts_at ?? '') }}">
                @error('starts_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
            <div class="col-sm-6 col-md-3">
                <label class="form-label" for="madsEndsAt">Ends <span class="mkt-muted fw-normal">(optional)</span></label>
                <input @class(['form-control', 'is-invalid' => $errors->has('ends_at')]) id="madsEndsAt" type="date" name="ends_at" value="{{ old('ends_at', $campaign->ends_at ?? '') }}">
                @error('ends_at')<div class="invalid-feedback">{{ $message }}</div>@enderror
            </div>
        </div>
    </fieldset>

    <fieldset class="mkt-field-group" aria-describedby="madsPlacementsHint">
        <legend class="mads-group-title">Placements</legend>
        <p class="mads-group-hint" id="madsPlacementsHint">Where you plan to show the ads. Choose at least one.</p>
        <div class="mads-checks">
            @foreach(['facebook' => 'Facebook', 'instagram' => 'Instagram', 'messenger' => 'Messenger', 'audience_network' => 'Audience Network'] as $p => $pLabel)
                <div class="form-check">
                    <input class="form-check-input @error('platforms') is-invalid @enderror" type="checkbox" name="platforms[]" value="{{ $p }}" id="madsPlatform{{ $loop->index }}" @checked(in_array($p, (array) $savedPlatforms))>
                    <label class="form-check-label" for="madsPlatform{{ $loop->index }}">{{ $pLabel }}</label>
                </div>
            @endforeach
        </div>
        @error('platforms')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
    </fieldset>

    <div class="mkt-panel-foot">
        <a class="btn btn-light border" href="{{ route('admin.meta-ads.campaign-list') }}">Cancel</a>
        <button type="submit" class="btn btn-primary ms-auto" @disabled($adAccounts->isEmpty())>Save draft &amp; continue</button>
    </div>
</form>
</div>
</div>

@push('scripts')
<script>
(function () {
    var select = document.getElementById('madsAdAccount'), label = document.getElementById('madsBudgetCurrency');
    if (!select || !label) return;
    select.addEventListener('change', function () {
        var option = select.options[select.selectedIndex];
        var currency = option ? option.getAttribute('data-currency') : '';
        if (currency) label.textContent = currency;
    });
})();
</script>
@endpush
@endsection
