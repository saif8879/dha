@extends('layouts.admin')
@section('content')
@php($B = \App\Services\Billing\MonthlyBundle::class)
@php($live = $account->live())
@php($code = $live && $B::has($account->planCode) ? $account->planCode : null)
@include('admin.billing-credits._bundle-styles')
<x-page-header title="My Plan" subtitle="One package for your whole account: every business, branch and team member" :breadcrumbs="['Dashboard'=>'/admin/dashboard/owner-dashboard','My Plan'=>'#']">
    <x-slot:actions>
        <a class="btn btn-outline-navy btn-sm" href="{{ route('admin.billing-credits.credit-wallet') }}">Wallet</a>
        <a class="btn btn-navy btn-sm" href="{{ route('admin.billing-credits.plan-comparison') }}">{{ $code ? 'Change or renew package' : 'Choose a package' }}</a>
    </x-slot:actions>
</x-page-header>

@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif
@foreach($reviews as $review)
    <div class="alert alert-warning d-flex gap-2"><i class="bi bi-hourglass-split"></i><div><b>Account review:</b> this account has {{ $B::count((int) $review->usage_value) }} {{ str_replace('_', ' ', $review->resource) }}, above the {{ $B::count((int) $review->limit_value) }} in your package. Nothing is blocked and no fee is added. Our team will contact you about the right package.</div></div>
@endforeach

@if($live && $cancelled)
    <div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2" role="status">
        <div><i class="bi bi-calendar-x me-1" aria-hidden="true"></i><b>Package cancelled.</b> You keep {{ $account->packageName() }} until {{ \App\Support\IndiaTime::show($subscription->ends_at, '—', 'd M Y') }}. You will not be charged again.</div>
        @if($isOwner)<form method="post" action="{{ route('admin.billing-credits.resume') }}">@csrf<button class="btn btn-navy btn-sm">Keep my package</button></form>@endif
    </div>
@endif

@if(! $live)
    <div class="alert alert-info d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>This account has no active package. AI replies and images use bought credits only. <a href="{{ route('admin.billing-credits.plan-comparison') }}">Choose Launch, Grow or Scale</a>@if($trialPlan), or start the free {{ $B::trialDays() }}-day trial with {{ $B::credits($B::trialUnits()) }} credits. It can be used once per account.@else.@endif</div>
        @if($trialPlan)
            <form method="post" action="{{ route('admin.billing-credits.subscription-change') }}">@csrf<input type="hidden" name="plan_id" value="{{ $trialPlan->id }}"><input type="hidden" name="idempotency_key" value="{{ (string) Illuminate\Support\Str::ulid() }}"><button class="btn btn-navy btn-sm">Start free trial</button></form>
        @endif
    </div>
@endif

<div class="bundle-card mb-4">
    <div class="bundle-hero">
        <img src="/assets/pricing/{{ $code && $code !== 'trial' ? $code : 'launch' }}.webp" alt="" width="120" height="80">
        <div class="flex-grow-1">
            <p class="bundle-name">{{ $account->packageName() }}@if($code && $code !== 'trial')<span class="bundle-hi" lang="hi">{{ $B::package($code)['name_hi'] }}</span>@endif</p>
            @if($code && $code !== 'trial')<p class="bundle-tagline">“{{ $B::package($code)['tagline'] }}”</p>@endif
            @if($live)
                <p class="bundle-note mb-0 mt-2">Cycle {{ \App\Support\IndiaTime::show($subscription->current_period_start, '—', 'd M Y') }} – {{ \App\Support\IndiaTime::show($subscription->current_period_end, '—', 'd M Y') }} · Billed in {{ $account->currency() }}</p>
                @if($code && in_array($code, $B::checkoutCodes(), true))<p class="bundle-note mb-0">Current package price {{ $B::money($B::price($code, $purchaseCurrency), $purchaseCurrency) }} a month{{ $purchaseCurrency === 'INR' ? ' + '.\App\Services\Billing\PackageGst::RATE_PERCENT.'% GST' : ', no GST' }}</p>@endif
            @endif
            @if($live && $changes->paidCycle($account) && ! $cancelled && ! $nextPlan)<p class="bundle-note mb-0">Paid month by month: nothing is charged automatically. Renew before {{ \App\Support\IndiaTime::show($subscription->current_period_end, '—', 'd M Y') }} to keep the package.</p>@endif
            @if($nextPlan)<p class="bundle-note mb-0 text-success"><i class="bi bi-check2-circle"></i> Next cycle already paid: {{ $nextPlan }} in {{ $nextCurrency }}, starting {{ \App\Support\IndiaTime::show($subscription->current_period_end, '—', 'd M Y') }}.</p>@endif
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    @php($allowance = $balance['allowance'])
    @php($usedPct = $allowance > 0 ? min(100, $balance['used_percent']) : 0)
    <div class="col-md-4"><div class="bundle-card bundle-stat h-100"><div class="label">Included credits this cycle</div><div class="value">{{ $B::credits($balance['included']) }}</div>
        <div class="bundle-meter my-2 {{ $usedPct >= 100 ? 'is-over' : ($usedPct >= 80 ? 'is-warn' : '') }}" role="progressbar" aria-label="Included credits used" aria-valuenow="{{ $usedPct }}" aria-valuemin="0" aria-valuemax="100"><span style="width:{{ $usedPct }}%"></span></div>
        <div class="hint">{{ $usedPct }}% of {{ $B::credits($allowance) }} used. Unused included credits end with the cycle.</div></div></div>
    <div class="col-md-4"><div class="bundle-card bundle-stat h-100"><div class="label">Bought credits</div><div class="value">{{ $B::credits($balance['purchased']) }}</div><div class="hint">Used after the included credits. They never expire.</div></div></div>
    <div class="col-md-4"><div class="bundle-card bundle-stat h-100"><div class="label">Team access · Support</div>
        @if(! $live)<div class="value" style="font-size:1.15rem">Not set yet</div><div class="hint">A package sets who sees which leads and how we support you.</div>
        @else<div class="value" style="font-size:1.15rem">{{ $B::label('team_access', $account->teamAccess()) }} · {{ $B::label('support', $account->support()) }}</div>
        <div class="hint">@switch($account->teamAccess())@case('assigned_leads')Team members see only the leads assigned to them.@break @case('manager_view')Managers see their team's leads; others see their own.@break @default The owner sees every business together; managers see their teams.@endswitch</div>@endif</div></div>
</div>

<div class="bundle-card mb-4">
    <div class="card-header">{{ $live ? 'Limits for the whole account' : 'Usage for the whole account' }}</div>
    <div class="table-responsive"><table class="table align-middle mb-0">
        <thead class="table-light"><tr><th>What</th><th class="text-end">In use</th><th class="text-end">Limit</th><th style="width:28%">Used</th></tr></thead>
        <tbody>
        @foreach($limits as $row)
            @php($pct = $row['limit'] ? min(100, (int) floor($row['used'] * 100 / max(1, $row['limit']))) : 0)
            <tr><td>{{ $row['name'] }}@if($row['add_ons'])<small class="d-block text-muted">Includes {{ $row['add_ons'] }} bought add-on{{ $row['add_ons'] === 1 ? '' : 's' }}</small>@endif</td>
                <td class="text-end">{{ $B::count($row['used']) }}</td><td class="text-end">{{ ! $live ? '—' : ($row['limit'] === null ? 'As agreed' : $B::count($row['limit'])) }}</td>
                <td>@if($live && $row['limit'] !== null)<div class="bundle-meter {{ $row['over'] ? 'is-over' : ($pct >= 80 ? 'is-warn' : '') }}"><span style="width:{{ $pct }}%"></span></div>@endif</td></tr>
        @endforeach
        </tbody></table></div>
    <div class="px-3 py-2 bundle-note">@if(! $live)<b>Limits start when you choose a package.</b> @endif Users include the owner. Extra users, WhatsApp numbers and branches can be added below. Above the business or customer-record limit, the account goes to review — nothing is blocked and no fee is added.</div>
</div>

@if($canBuyAddOns && $isOwner)
    @php($cur = $purchaseCurrency)
    <div class="bundle-card mb-4 bundle-addons">
        <div class="card-header">Add more for this cycle</div>
        <form method="post" action="{{ route('admin.billing-credits.add-ons') }}" class="p-3" data-addon-form>
            @csrf <input type="hidden" name="idempotency_key" value="{{ (string) Illuminate\Support\Str::ulid() }}">
            <input type="hidden" name="currency" value="{{ $cur }}">
            <input type="hidden" name="total_minor">
            @error('add_ons')<p class="alert alert-danger" role="alert">{{ $message }}</p>@enderror
            <div class="row g-3">
                @foreach($B::addOns() as $resource => $addOn)
                    @php($unit = $B::addOnPrice($resource, $cur))
                    <div class="col-md-4"><label class="form-label fw-semibold" for="addon-{{ $resource }}">{{ $addOn['name'] }}</label>
                        <div class="d-flex align-items-center gap-2"><input id="addon-{{ $resource }}" class="form-control" type="number" min="0" max="500" value="0" name="add_ons[{{ $resource }}]" data-unit="{{ $unit }}">
                        <span class="bundle-note">× {{ $B::money($unit, $cur) }} / month</span></div></div>
                @endforeach
            </div>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                <span class="bundle-note">Charged for the extra quantity only, at the published monthly price. Before taxes.</span>
                <button class="btn btn-navy">{{ $checkoutAvailable ? 'Pay' : 'Request' }} <span data-addon-total>{{ $B::money(0, $cur) }}</span></button>
            </div>
        </form>
    </div>
    <script>
        document.querySelectorAll('[data-addon-form]').forEach(function (form) {
            var out = form.querySelector('[data-addon-total]'), symbol = @json($B::symbol($cur)), indian = @json($cur === 'INR');
            var totalInput = form.elements.namedItem('total_minor');
            function money(minor) { var whole = Math.floor(minor / 100), cents = minor % 100;
                return symbol + whole.toLocaleString(indian ? 'en-IN' : 'en-US') + (cents ? '.' + String(cents).padStart(2, '0') : ''); }
            form.addEventListener('input', function () { var total = 0;
                form.querySelectorAll('[data-unit]').forEach(function (i) { total += Math.max(0, parseInt(i.value || '0', 10)) * parseInt(i.dataset.unit, 10); });
                totalInput.value = total;
                out.textContent = money(total); });
        });
    </script>
@endif

@if($isOwner && $changes->paidCycle($account) && array_sum($account->addOns()) > 0)
    <div class="bundle-card mb-4">
        <div class="card-header">Remove add-ons from your next billing date</div>
        <form method="post" action="{{ route('admin.billing-credits.add-ons.remove') }}" class="p-3">
            @csrf
            <div class="row g-3">
                @foreach($B::addOns() as $resource => $addOn)
                    @php($held = $account->addOns()[$resource] ?? 0)
                    @if($held > 0)
                        <div class="col-md-4"><label class="form-label fw-semibold" for="keep-{{ $resource }}">{{ \Illuminate\Support\Str::plural($addOn['name']) }} to keep</label>
                            <div class="d-flex align-items-center gap-2"><input id="keep-{{ $resource }}" class="form-control" type="number" min="0" max="{{ $held }}" name="keep[{{ $resource }}]" value="{{ $addOnsNext[$resource] ?? $held }}">
                            <span class="bundle-note text-nowrap">of {{ $held }} now</span></div></div>
                    @endif
                @endforeach
            </div>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3">
                <span class="bundle-note">This cycle keeps what you paid for. From {{ \App\Support\IndiaTime::show($subscription->current_period_end, '—', 'd M Y') }}, the renewal includes only the add-ons you keep.</span>
                <button class="btn btn-outline-navy">Save add-ons</button>
            </div>
        </form>
    </div>
@endif

<div class="row g-3">
    <div class="col-lg-7"><div class="bundle-card h-100">
        <div class="card-header">{{ $account->teamAccess() === 'owner_overview' ? 'Owner overview' : 'Businesses in this account' }}</div>
        <div class="table-responsive"><table class="table align-middle mb-0"><thead class="table-light"><tr><th>Business</th><th class="text-end">Branches</th><th class="text-end">WhatsApp numbers</th><th class="text-end">Customers</th></tr></thead><tbody>
            @foreach($businesses as $b)<tr><td>{{ $b->name }}</td><td class="text-end">{{ $b->branches }}</td><td class="text-end">{{ $b->numbers }}</td><td class="text-end">{{ $B::count($b->customers) }}</td></tr>@endforeach
        </tbody></table></div>
    </div></div>
    <div class="col-lg-5"><div class="bundle-card h-100">
        <div class="card-header">In every package</div>
        <ul class="list-unstyled p-3 mb-0 row g-2">@foreach($B::includedEverywhere() as $item)<li class="col-6"><i class="bi bi-check-circle text-success me-2"></i>{{ $item }}</li>@endforeach
            <li class="col-12 bundle-note mt-2">AI replies (0.25 credit) and AI images (8 credits) use the wallet. Manual replies are free.</li></ul>
    </div></div>
</div>
@if($isOwner && $live && ! $cancelled && $account->planCode !== 'empire')
    <div class="bundle-card mt-4">
        <div class="card-header">Cancel package</div>
        <form method="post" action="{{ route('admin.billing-credits.cancel') }}" class="p-3" onsubmit="return confirm('Cancel your package? You keep it until the paid period ends.');">
            @csrf
            <p class="mb-2">You keep {{ $account->packageName() }} until {{ \App\Support\IndiaTime::show($changes->lastPaidDay($account), '—', 'd M Y') }}. After that it stops, and you are not charged again. Unused days are not refunded. Bought credits stay in your wallet. <a href="{{ route('website.refunds') }}" target="_blank" rel="noopener">Refund and Cancellation Policy</a></p>
            <label class="form-label small" for="cancel-reason">Why are you leaving? (optional)</label>
            <textarea id="cancel-reason" name="reason" class="form-control mb-2" rows="2" maxlength="500"></textarea>
            <button class="btn btn-outline-danger">Cancel package</button>
        </form>
    </div>
@endif
@endsection
