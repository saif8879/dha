@extends('layouts.admin')
@section('content')
@php($B = \App\Services\Billing\MonthlyBundle::class)
@php($G = \App\Services\Billing\PackageGst::class)
@include('admin.billing-credits._bundle-styles')
<x-page-header title="Choose a package" subtitle="Monthly Bundle: one subscription for your whole account. AI replies and images share the monthly credits." :breadcrumbs="['Dashboard'=>'/admin/dashboard/owner-dashboard','Billing'=>'#','Packages'=>'#']"/>
{{-- The package picked on the website's pricing page stands out, and its button gets the focus. --}}
<style>.bundle-card.is-chosen{border:2px solid #f59e0b;box-shadow:0 0 0 4px rgb(245 158 11 / 18%)}.bundle-badge.is-chosen{background:#b45309}</style>

@error('plan_id')<div class="alert alert-danger" role="alert">{{ $message }}</div>@enderror
@error('billing_address')<div class="alert alert-danger" role="alert">{{ $message }} <a href="{{ route('admin.business-setup.business-address') }}">Edit billing address</a></div>@enderror
@if($account->live() && ! $account->onTrial() && $account->currency() !== $currency)
    <div class="alert alert-info">Your current cycle is billed in {{ $account->currency() }}. A package paid in {{ $currency }} starts a new cycle in {{ $currency }}.</div>
@endif
@if(($chosen ?? null) === 'trial')
    <div class="alert alert-info" role="status">{{ $trialUsed ? 'The free trial can be used only once, and this account has already had a package or trial. Choose a package below.' : 'You picked the free trial on our website. Press "Start free trial" below to begin.' }}</div>
@elseif($chosen ?? null)
    <div class="alert alert-info" role="status">You picked {{ $B::name($chosen) }} on our website. It is marked below. Check the price, then press its button to continue.</div>
@endif
@if(! $trialUsed)
    <div class="bundle-card mb-4 p-3 d-flex flex-wrap align-items-center justify-content-between gap-3 {{ ($chosen ?? null) === 'trial' ? 'is-chosen' : '' }}" id="package-trial">
        <div><b>Free {{ $B::trialDays() }}-day trial</b> with {{ $B::credits($B::trialUnits()) }} credits, once — enough for {{ intdiv($B::trialUnits(), $B::rateUnits('ai_reply')) }} AI replies. Self-setup is free. Meta charges may apply.</div>
        @php($trial = $plans->firstWhere('code', 'trial'))
        @if($trial)<form method="post" action="{{ route('admin.billing-credits.subscription-change') }}">@csrf<input type="hidden" name="plan_id" value="{{ $trial->id }}"><input type="hidden" name="idempotency_key" value="{{ (string) Illuminate\Support\Str::ulid() }}"><button class="btn btn-outline-navy" @if(($chosen ?? null) === 'trial') autofocus @endif>Start free trial</button></form>@endif
    </div>
@endif

<div class="row g-4">
@foreach($B::packages() as $p)
    @php($plan = $plans->firstWhere('code', $p['code']))
    @php($isCurrent = $account->live() && $account->planCode === $p['code'])
    @php($isChosen = ($chosen ?? null) === $p['code'])
    <div class="col-md-6 col-xl-3" id="package-{{ $p['code'] }}"><div class="bundle-card bundle-pack {{ ($p['featured'] ?? false) ? 'is-featured' : '' }} {{ $isChosen ? 'is-chosen' : '' }}">
        @if($isCurrent)<span class="bundle-badge is-current">Current</span>@elseif($isChosen)<span class="bundle-badge is-chosen">Your pick</span>@elseif($p['featured'] ?? false)<span class="bundle-badge">Most chosen</span>@endif
        <img src="/assets/pricing/{{ $p['code'] }}.webp" alt="" width="190" height="110" loading="lazy">
        <h3 class="h4 fw-bold mb-0">{{ $p['name'] }} <span class="bundle-hi" lang="hi">{{ $p['name_hi'] }}</span></h3>
        <p class="bundle-tagline small">“{{ $p['tagline'] }}”</p>
        @if($p['custom_quote'] ?? false)
            <div class="price">Custom quote</div><div class="bundle-note">Price and limits as agreed</div>
            <ul><li><span>Credits, users, numbers</span><span>As agreed</span></li><li><span>Businesses and branches</span><span>As agreed</span></li><li><span>Team access</span><span>As agreed</span></li><li><span>Support</span><span>As agreed</span></li></ul>
            <form method="post" action="{{ route('admin.billing-credits.request-quote') }}" class="mt-auto">@csrf
                <label class="form-label small" for="quote-note">Tell us what you need (optional)</label>
                <textarea id="quote-note" name="message" class="form-control form-control-sm mb-2" rows="2" maxlength="2000"></textarea>
                <button class="btn btn-navy w-100" @if($isChosen) autofocus @endif>Request a quote</button></form>
        @else
            <div class="price">{{ $B::money($B::price($p['code'], $currency), $currency) }}</div><div class="bundle-note">{{ $currency === 'INR' ? 'per month + '.$G::RATE_PERCENT.'% GST · '.$B::money($G::withGst($B::price($p['code'], $currency)), $currency).' in all' : 'per month · no GST' }}</div>
            <ul>
                <li><span>Included AI credits</span><span>{{ $B::count(intdiv($B::includedUnits($p['code']), 100)) }}</span></li>
                <li><span>Team users</span><span>{{ $p['limits']['users'] }}</span></li>
                <li><span>WhatsApp numbers</span><span>{{ $p['limits']['whatsapp_numbers'] }}</span></li>
                <li><span>Businesses</span><span>{{ $p['limits']['businesses'] }}</span></li>
                <li><span>Branches</span><span>{{ $p['limits']['branches'] }}</span></li>
                <li><span>Customer records</span><span>{{ $B::count($p['limits']['customer_records']) }}</span></li>
                <li><span>Team access</span><span>{{ $B::label('team_access', $p['team_access']) }}</span></li>
                <li><span>Support</span><span>{{ $B::label('support', $p['support']) }}</span></li>
            </ul>
            @if($plan)
            <form method="get" action="{{ route('admin.billing-credits.package-checkout') }}" class="mt-auto bundle-addons">
                <input type="hidden" name="plan_id" value="{{ $plan->id }}">
                <details class="mb-2"><summary class="small fw-semibold">Add extra users, numbers or branches</summary>
                    @foreach($addOns as $resource => $addOn)
                        @php($held = $isCurrent ? ($renewalAddOns[$resource] ?? 0) : 0)
                        <div class="d-flex align-items-center justify-content-between gap-2 mt-2"><label class="small" for="{{ $p['code'] }}-{{ $resource }}">{{ $addOn['name'] }} <span class="text-muted">{{ $B::money($B::addOnPrice($resource, $currency), $currency) }}</span></label>
                            <input id="{{ $p['code'] }}-{{ $resource }}" class="form-control form-control-sm" type="number" min="0" max="500" value="{{ $held }}" name="add_ons[{{ $resource }}]"></div>
                    @endforeach
                </details>
                @php($change = $changes->kind($account, $p['code']))
                <button class="btn {{ ($p['featured'] ?? false) || $isChosen ? 'btn-navy' : 'btn-outline-navy' }} w-100" @if($isChosen) autofocus @endif>
                    {{ match($change) { 'renew' => 'Renew '.$p['name'], 'upgrade' => 'Upgrade to '.$p['name'], 'downgrade' => 'Switch to '.$p['name'], default => 'Choose '.$p['name'] } }}{{ $checkoutAvailable ? '' : ' (request)' }}</button>
                @if($change === 'renew')<p class="bundle-note mt-2 mb-0">Paying now queues the next cycle. It starts when this one ends, so no paid day is lost.</p>
                @elseif($change === 'upgrade')<p class="bundle-note mt-2 mb-0">Starts at once. The unused value of your current month, about {{ $B::money($changes->unusedValue($account, $currency), $currency) }}, is taken off the price.</p>
                @elseif($change === 'downgrade')<p class="bundle-note mt-2 mb-0">Starts on your next billing date, {{ \App\Support\IndiaTime::show($account->subscription->current_period_end, '—', 'd M Y') }}. Your current package stays until then.</p>@endif
            </form>
            @endif
        @endif
    </div></div>
@endforeach
</div>

<div class="row g-4 mt-1">
    <div class="col-lg-6"><div class="bundle-card h-100"><div class="card-header">Add-ons (per month)</div><table class="table mb-0"><tbody>
        @foreach($addOns as $resource => $addOn)<tr><td>{{ $addOn['name'] }}</td><td class="text-end fw-bold">{{ $B::money($B::addOnPrice($resource, $currency), $currency) }}</td></tr>@endforeach
    </tbody></table><p class="bundle-note px-3 py-2 mb-0">Charged only for resources above the package. Example: Grow with 12 users, 4 numbers and 4 branches adds {{ $B::money($B::growExampleAddOns($currency), $currency) }} a month.</p></div></div>
    <div class="col-lg-6"><div class="bundle-card h-100"><div class="card-header">Wallet · {{ $B::money(100, $currency) }} buys {{ $B::unitsPerMinor($currency) }} {{ $currency === 'INR' ? 'credit' : 'credits' }}</div><table class="table mb-0"><tbody>
        @foreach($B::usageRates() as $code => $rate)<tr><td>{{ $rate['name'] }}</td><td class="text-end fw-bold">{{ $B::credits($B::rateUnits($code)) }} credits</td></tr>@endforeach
    </tbody></table><p class="bundle-note px-3 py-2 mb-0">Included credits are used first and end with the cycle. Bought credits carry forward.</p></div></div>
</div>
@php($markup = (int) $B::data()['usd_rule']['markup_percent'])
<p class="bundle-note mt-3">
    @if($currency === 'USD')
        Businesses billed outside India pay in US dollars, and no Indian GST is charged. Dollar package and add-on prices are the rupee price at the latest ECB reference rate{{ $markup > 0 ? ', plus '.$markup.'%' : '' }}, rounded up to a whole dollar.
    @else
        Businesses billed in India pay {{ $G::RATE_PERCENT }}% GST on packages, shown at checkout before you pay.
    @endif
    Prices are before Meta delivery. Your <a href="{{ route('admin.business-setup.business-address') }}">billing address</a> decides the currency. Monthly Bundle v{{ $B::version() }}.
</p>
@endsection
