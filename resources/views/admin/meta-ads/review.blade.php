@extends('layouts.admin')
@section('content')
@php
    $objectiveLabels = ['OUTCOME_LEADS' => 'Leads', 'OUTCOME_TRAFFIC' => 'Traffic', 'OUTCOME_SALES' => 'Sales'];
    $optimizationLabels = ['LEAD_GENERATION' => 'Lead generation', 'LINK_CLICKS' => 'Link clicks', 'CONVERSIONS' => 'Conversions'];
    $ctaLabels = ['GET_QUOTE' => 'Get quote', 'LEARN_MORE' => 'Learn more', 'SIGN_UP' => 'Sign up', 'SHOP_NOW' => 'Shop now'];
    $platformLabels = ['facebook' => 'Facebook', 'instagram' => 'Instagram', 'messenger' => 'Messenger', 'audience_network' => 'Audience Network'];
    $readable = fn ($value, array $labels) => $labels[$value] ?? (\Illuminate\Support\Str::headline(\Illuminate\Support\Str::lower((string) $value)) ?: 'Not set');
    $day = fn ($value) => $value ? rescue(fn () => \Illuminate\Support\Carbon::parse($value)->format('j M Y'), (string) $value, false) : null;

    $currency = $campaign->currency ?: ($adAccount->currency ?? '');
    $platforms = (array) (json_decode($campaign->metadata ?? '{}', true)['platforms'] ?? []);
    $target = json_decode($adSet->targeting ?? '{}', true) ?: [];
    $creativeMeta = json_decode($creative->metadata ?? '{}', true) ?: [];
    $objective = $objectiveLabels[$campaign->objective] ?? $readable(\Illuminate\Support\Str::after((string) $campaign->objective, 'OUTCOME_'), []);

    $inMeta = (bool) $campaign->provider_campaign_id;
    $operationStatus = $operation->status ?? null;
    $missing = array_keys(array_filter(['the audience and budget (step 2)' => ! $adSet, 'the ad text (step 3)' => ! $creative]));
    $canPublish = ! $inMeta && ! $operation && $missing === [];
    $editStep1 = route('admin.meta-ads.create-edit-campaign', ['campaign' => $campaign->public_id]);
    $editStep2 = route('admin.meta-ads.wizard.ad-set', $campaign->public_id);
    $editStep3 = route('admin.meta-ads.wizard.creative', $campaign->public_id);
@endphp
<div class="mkt-page">
<x-page-header :title="$inMeta ? $campaign->name : 'Review & publish'" :subtitle="$inMeta ? 'Created in Meta as a paused campaign.' : $campaign->name.' · Step 4 of 4'"
    :breadcrumbs="['FB & Insta Ads' => route('admin.meta-ads.campaign-list'), $campaign->name => $inMeta ? '#' : $editStep1, 'Review' => '#']" />
@include('admin.meta-ads._nav')

<div class="mkt-gap">
@include('admin.meta-ads._stepper', ['step' => 4, 'campaign' => $campaign, 'locked' => $inMeta])

@if(session('success'))
    <div class="mkt-callout is-ok" role="status"><i class="bi bi-check-circle" aria-hidden="true"></i><span>{{ session('success') }}</span></div>
@endif

@if($inMeta)
    <div class="mkt-callout is-ok" role="status">
        <i class="bi bi-check-circle" aria-hidden="true"></i>
        <span><strong>Created in your Meta ad account as Paused.</strong> Meta campaign ID: <span class="mads-id">{{ $campaign->provider_campaign_id }}</span>. Only the campaign name and goal were sent. Add the audience, budget and ad in Meta Ads Manager, then switch the campaign on there.</span>
    </div>
@elseif($operationStatus === 'failed')
    <div class="mkt-callout is-bad" role="alert">
        <i class="bi bi-x-octagon" aria-hidden="true"></i>
        <span><strong>Meta did not accept this campaign.</strong>@if($operation->error_message) {{ rtrim($operation->error_message, '. ') }}.@endif
            Dhanode stopped after {{ (int) $operation->attempts }} {{ \Illuminate\Support\Str::plural('try', (int) $operation->attempts) }}, and this page cannot send it again yet. See <a href="{{ route('admin.meta-ads.ad-sync-errors') }}">Sync problems</a>.</span>
    </div>
@elseif($operationStatus === 'retrying')
    <div class="mkt-callout is-warn" role="status">
        <i class="bi bi-arrow-repeat" aria-hidden="true"></i>
        <span><strong>Meta did not accept it yet. Dhanode will try again by itself</strong> (up to 3 tries; {{ (int) $operation->attempts }} so far).@if($operation->error_message) Last error: {{ rtrim($operation->error_message, '. ') }}.@endif Reload this page later to see the result.</span>
    </div>
@elseif(in_array($operationStatus, ['queued', 'processing'], true))
    <div class="mkt-callout" role="status">
        <i class="bi bi-hourglass-split" aria-hidden="true"></i>
        <span><strong>{{ $operationStatus === 'queued' ? 'Waiting to send to Meta.' : 'Sending to Meta now.' }}</strong> Reload this page in a minute to see the result.</span>
    </div>
@elseif($operation)
    <div class="mkt-callout" role="status">
        <i class="bi bi-info-circle" aria-hidden="true"></i>
        <span>Publish status: @include('admin.meta-ads._status', ['status' => $operationStatus])</span>
    </div>
@else
    <div class="mkt-callout">
        <i class="bi bi-info-circle" aria-hidden="true"></i>
        <span><strong>What publishing does:</strong> Dhanode creates this campaign in your Meta ad account as Paused. Ad sets and ads are not sent yet; finish and switch it on in Meta Ads Manager. Meta gets the campaign name and goal only. Budget, dates, placements, audience and ad text stay in Dhanode.</span>
    </div>
@endif

<div class="row g-3">
    <div class="col-lg-6">
        <section class="mkt-panel h-100" aria-labelledby="madsReviewCampaign">
            <div class="mkt-panel-head">
                <h2 id="madsReviewCampaign">Campaign</h2>
                @unless($inMeta)<a class="btn btn-sm btn-light border" href="{{ $editStep1 }}">Edit<span class="visually-hidden"> campaign</span></a>@endunless
            </div>
            <div class="mkt-panel-body">
                <dl class="mkt-dl">
                    <dt>Name</dt><dd>{{ $campaign->name }}</dd>
                    <dt>Goal</dt><dd>{{ $objective }}</dd>
                    <dt>Daily budget</dt><dd class="mkt-num">{{ $currency }} {{ number_format(((int) $campaign->daily_budget_minor) / 100, 2) }} per day</dd>
                    <dt>Dates</dt><dd>{{ $day($campaign->starts_at) ?? 'No start date' }} to {{ $day($campaign->ends_at) ?? 'no end date' }}</dd>
                    <dt>Placements</dt><dd>{{ collect($platforms)->map(fn ($p) => $platformLabels[$p] ?? $p)->implode(', ') ?: 'Not set' }}</dd>
                    <dt>Status</dt><dd>@include('admin.meta-ads._status', ['status' => $campaign->status])</dd>
                </dl>
            </div>
        </section>
    </div>

    <div class="col-lg-6">
        <section class="mkt-panel h-100" aria-labelledby="madsReviewAccount">
            <div class="mkt-panel-head">
                <h2 id="madsReviewAccount">Ad account</h2>
                @unless($inMeta)<a class="btn btn-sm btn-light border" href="{{ $editStep1 }}">Change<span class="visually-hidden"> ad account</span></a>@endunless
            </div>
            <div class="mkt-panel-body">
                @if($adAccount)
                    <dl class="mkt-dl">
                        <dt>Name</dt><dd><span class="mkt-pf-text"><span class="mkt-pf is-sm" data-pf="meta" aria-hidden="true"><i class="bi bi-meta"></i></span>{{ $adAccount->name ?: 'No name' }}</span></dd>
                        <dt>Account ID</dt><dd class="mads-id">{{ $adAccount->provider_ad_account_id }}</dd>
                        <dt>Currency</dt><dd>{{ $adAccount->currency ?: 'Not given by Meta' }}</dd>
                        <dt>Status</dt><dd>@include('admin.meta-ads._status', ['status' => $adAccount->status])</dd>
                    </dl>
                    @if(! $inMeta && $adAccount->status !== 'active')
                        <p class="small mt-3 mb-0"><strong>This ad account is not active.</strong> <a href="{{ route('admin.meta-ads.connect-facebook-instagram') }}">Connect Facebook again</a> before you publish.</p>
                    @endif
                @else
                    <div class="mkt-empty is-compact">
                        <p class="mkt-empty-title">Ad account not found</p>
                        <p class="mkt-empty-text">Choose an ad account in step 1.</p>
                    </div>
                @endif
            </div>
        </section>
    </div>

    <div class="col-lg-6">
        <section class="mkt-panel h-100" aria-labelledby="madsReviewAudience">
            <div class="mkt-panel-head">
                <h2 id="madsReviewAudience">Audience &amp; budget</h2>
                @if($adSet && ! $inMeta)<a class="btn btn-sm btn-light border" href="{{ $editStep2 }}">Edit<span class="visually-hidden"> audience and budget</span></a>@endif
            </div>
            <div class="mkt-panel-body">
                @if($adSet)
                    <dl class="mkt-dl">
                        <dt>Ad set name</dt><dd>{{ $adSet->name }}</dd>
                        <dt>Optimise for</dt><dd>{{ $readable($adSet->optimization_goal, $optimizationLabels) }}</dd>
                        <dt>Locations</dt><dd>{{ implode(', ', (array) ($target['locations'] ?? [])) ?: 'Not set' }}</dd>
                        <dt>Age</dt><dd>{{ $target['age_min'] ?? 18 }} to {{ $target['age_max'] ?? 65 }}</dd>
                        <dt>Interests</dt><dd>{{ implode(', ', (array) ($target['interests'] ?? [])) ?: 'None' }}</dd>
                        <dt>Budget</dt><dd class="mkt-num">{{ $currency }} {{ number_format(((int) $adSet->budget_minor) / 100, 2) }}</dd>
                    </dl>
                @else
                    <div class="mkt-empty is-compact">
                        <p class="mkt-empty-title">Not added yet</p>
                        <p class="mkt-empty-text">Who should see the ads, and the budget.</p>
                        @unless($inMeta)<a class="btn btn-sm btn-outline-secondary" href="{{ $editStep2 }}">Add audience &amp; budget</a>@endunless
                    </div>
                @endif
            </div>
        </section>
    </div>

    <div class="col-lg-6">
        <section class="mkt-panel h-100" aria-labelledby="madsReviewAd">
            <div class="mkt-panel-head">
                <h2 id="madsReviewAd">Ad text</h2>
                @if($creative && ! $inMeta)<a class="btn btn-sm btn-light border" href="{{ $editStep3 }}">Edit<span class="visually-hidden"> ad text</span></a>@endif
            </div>
            <div class="mkt-panel-body">
                @if($creative)
                    <dl class="mkt-dl">
                        <dt>Ad name</dt><dd>{{ $creative->name }}</dd>
                        <dt>Facebook Page ID</dt><dd class="mads-id">{{ $creativeMeta['page_id'] ?? 'Not set' }}</dd>
                        <dt>Headline</dt><dd>{{ $creative->headline }}</dd>
                        <dt>Main text</dt><dd class="mads-pre">{{ \Illuminate\Support\Str::limit((string) $creative->primary_text, 400) }}</dd>
                        @if($creative->description)<dt>Description</dt><dd>{{ $creative->description }}</dd>@endif
                        <dt>Button</dt><dd>{{ $readable($creative->call_to_action, $ctaLabels) }}</dd>
                        <dt>Website link</dt><dd>{{ $creative->destination_url ?: 'Not set' }}</dd>
                    </dl>
                @else
                    <div class="mkt-empty is-compact">
                        <p class="mkt-empty-title">Not added yet</p>
                        <p class="mkt-empty-text">The headline, text and link of the ad.</p>
                        @unless($inMeta)<a class="btn btn-sm btn-outline-secondary" href="{{ $editStep3 }}">Add ad text</a>@endunless
                    </div>
                @endif
            </div>
        </section>
    </div>
</div>

<div class="mkt-panel">
    <div class="mkt-panel-body d-flex flex-wrap align-items-center gap-2">
        @if($inMeta)
            <a class="btn btn-light border" href="{{ route('admin.meta-ads.campaign-list') }}"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>All campaigns</a>
        @else
            <a class="btn btn-light border" href="{{ $editStep3 }}"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>Back</a>
            @if($missing !== [])
                <span class="ms-auto small mkt-muted" id="madsPublishBlocked">Add {{ implode(' and ', $missing) }} before you publish.</span>
            @elseif($operation)
                <span class="ms-auto small mkt-muted" id="madsPublishBlocked">{{ $operationStatus === 'failed' ? 'This page cannot send the campaign again yet.' : 'Already sent to the queue.' }}</span>
            @endif
            <button type="button" @class(['btn btn-primary', 'ms-auto' => $canPublish]) data-bs-toggle="modal" data-bs-target="#madsPublishModal" @disabled(! $canPublish) @unless($canPublish) aria-describedby="madsPublishBlocked" @endunless>
                <i class="bi bi-send me-1" aria-hidden="true"></i>Publish to Meta (paused)…
            </button>
        @endif
    </div>
</div>
</div>
</div>

@if($canPublish)
<div class="modal fade" id="madsPublishModal" tabindex="-1" aria-labelledby="madsPublishTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="POST" action="{{ route('admin.meta-ads.wizard.publish', $campaign->public_id) }}">@csrf
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="madsPublishTitle">Create this campaign in Meta?</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>Dhanode creates this campaign in your Meta ad account as Paused. Ad sets and ads are not sent yet; finish and switch it on in Meta Ads Manager.</p>
                <dl class="mkt-dl mb-0">
                    <dt>Ad account</dt><dd>{{ $adAccount->name ?? 'Not found' }}@if($adAccount) <span class="mkt-muted">({{ $adAccount->provider_ad_account_id }})</span>@endif</dd>
                    <dt>Sent to Meta</dt><dd>Name “{{ $campaign->name }}”, goal {{ $objective }}, status Paused</dd>
                    <dt>Stays in Dhanode</dt><dd>Budget, dates, placements, audience and ad text</dd>
                </dl>
                <p class="small mkt-muted mt-3 mb-0">Afterwards the campaign name and goal can no longer be changed in Dhanode.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Create in Meta (paused)</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection
