@extends('layouts.admin')
@section('content')
@php($B = \App\Services\Billing\MonthlyBundle::class)
@include('admin.billing-credits._bundle-styles')
<x-page-header title="Top up wallet" subtitle="Bought credits never expire. ₹1 = 1 credit · $1 = 80 credits." :breadcrumbs="['Dashboard'=>'/admin/dashboard/owner-dashboard','Wallet'=>route('admin.billing-credits.credit-wallet'),'Top up'=>'#']"/>
<div class="alert alert-info">{{ $checkoutAvailable ? 'You pay on a secure Razorpay page (UPI, card or net banking). Credits are added to your wallet as soon as the payment is confirmed, usually within a minute.' : 'Online payment is not switched on yet. Your request creates an order, and our team adds the credits after confirming your payment.' }}</div>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="bundle-card p-4 h-100">
            <h2 class="h5 fw-bold">Any amount</h2>
            <form method="post" action="{{ route('admin.billing-credits.top-up') }}" data-topup>
                @csrf <input type="hidden" name="idempotency_key" value="{{ (string) Illuminate\Support\Str::ulid() }}">
                @if($currency)
                    <input type="hidden" name="currency" value="{{ $currency }}">
                    <p class="bundle-note">This billing cycle is in {{ $currency }}, so top-ups are in {{ $currency }} too.</p>
                @else
                    <div class="mb-3"><div class="btn-group bundle-toggle" role="group" aria-label="Currency">
                        @foreach(['INR' => '₹ INR', 'USD' => '$ USD'] as $c => $label)
                            <input type="radio" class="btn-check" name="currency" id="cur-{{ $c }}" value="{{ $c }}" @checked($c === 'INR')><label class="btn btn-outline-navy btn-sm" for="cur-{{ $c }}">{{ $label }}</label>
                        @endforeach
                    </div></div>
                @endif
                <label class="form-label fw-semibold" for="topup-amount">Amount</label>
                <div class="input-group mb-2 has-validation"><span class="input-group-text" data-symbol>{{ $B::symbol($currency ?? 'INR') }}</span>
                    <input id="topup-amount" class="form-control @error('amount') is-invalid @enderror" name="amount" inputmode="decimal" required autocomplete="off" aria-describedby="topup-amount-error" value="{{ old('amount', ($currency ?? 'INR') === 'USD' ? '5' : '500') }}" pattern="\d{1,7}(\.\d{1,2})?">
                    <div id="topup-amount-error" class="invalid-feedback" data-amount-error role="alert">@error('amount'){{ $message }}@enderror</div></div>
                <p class="fw-semibold mb-1">You get <span data-credits>—</span> credits</p>
                <p class="bundle-note">Top up from {{ $B::money($minimum['INR'], 'INR') }} to {{ $B::money($maximum['INR'], 'INR') }}, or from {{ $B::money($minimum['USD'], 'USD') }} to {{ $B::money($maximum['USD'], 'USD') }}. In USD each cent buys 0.80 credit.</p>
                <button class="btn btn-navy w-100" data-topup-submit>{{ $checkoutAvailable ? 'Pay and top up' : 'Request top-up' }}</button>
            </form>
        </div>
    </div>
    <div class="col-lg-7">
        @if($packs->isNotEmpty())
            <div class="row g-3">@foreach($packs as $pack)
                <div class="col-md-4"><div class="bundle-card p-3 h-100 text-center {{ $pack->is_featured ? 'is-featured' : '' }}">
                    <h3 class="h6 fw-bold">{{ $pack->name }}</h3><div class="h3 fw-bold mb-0">{{ $B::count((int) $pack->credits) }}</div><p class="bundle-note">credits</p>
                    <p class="fw-bold">{{ $B::money((int) $pack->price_minor, $pack->currency) }}</p>
                    <form method="post" action="{{ route('admin.billing-credits.buy-credit-pack.store') }}">@csrf<input type="hidden" name="credit_pack_id" value="{{ $pack->id }}"><input type="hidden" name="idempotency_key" value="{{ (string) Illuminate\Support\Str::ulid() }}"><button class="btn btn-outline-navy w-100">{{ $checkoutAvailable ? 'Buy' : 'Request' }}</button></form>
                </div></div>
            @endforeach</div>
        @endif
        <div class="bundle-card p-3 mt-3"><p class="mb-1 fw-semibold">How the wallet is used</p><p class="bundle-note mb-0">Each month your package's included credits are used first. Bought credits are used after them and carry forward when the allowance resets. AI reply 0.25 credit · AI image 8 credits · manual reply free.</p></div>
    </div>
</div>
<script>
    (function () {
        var form = document.querySelector('[data-topup]'); if (!form) return;
        var input = form.querySelector('#topup-amount'), out = form.querySelector('[data-credits]'), symbol = form.querySelector('[data-symbol]'), fixed = @json($currency);
        var error = form.querySelector('[data-amount-error]'), submit = form.querySelector('[data-topup-submit]');
        var limits = { min: @json($minimum), max: @json($maximum) };
        function currency() { if (fixed) return fixed; var c = form.querySelector('input[name=currency]:checked'); return c ? c.value : 'INR'; }
        function money(minor, cur) { return (cur === 'USD' ? '$' : '₹') + (minor / 100).toLocaleString(cur === 'USD' ? 'en-US' : 'en-IN', { maximumFractionDigits: 2 }); }
        // The same rules as the server: a positive number with up to two decimals, within the smallest and largest top-up.
        function problem(cur) {
            var value = (input.value || '').trim();
            if (value === '') return 'Enter the amount to add.';
            var m = /^(\d{1,7})(?:\.(\d{1,2}))?$/.exec(value);
            if (!m) return 'Enter a positive amount in numbers, like 500 or 2.50.';
            var minor = parseInt(m[1], 10) * 100 + parseInt(((m[2] || '') + '00').slice(0, 2), 10);
            if (minor < limits.min[cur]) return 'The smallest online top-up is ' + money(limits.min[cur], cur) + '.';
            if (minor > limits.max[cur]) return 'The largest top-up at one time is ' + money(limits.max[cur], cur) + '.';
            return null;
        }
        function update(event) {
            var cur = currency(); symbol.textContent = cur === 'USD' ? '$' : '₹';
            var issue = problem(cur), typed = event && event.type === 'input';
            submit.disabled = issue !== null;
            if (issue === null || typed || (input.value || '').trim() !== '') {
                input.classList.toggle('is-invalid', issue !== null); error.textContent = issue || '';
            }
            if (issue !== null) { out.textContent = '—'; return; }
            var m = /^(\d{1,7})(?:\.(\d{1,2}))?$/.exec(input.value.trim());
            var minor = parseInt(m[1], 10) * 100 + parseInt(((m[2] || '') + '00').slice(0, 2), 10);
            var units = cur === 'USD' ? minor * 80 : minor;
            out.textContent = (units / 100).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }
        form.addEventListener('input', update); form.addEventListener('change', update);
        form.addEventListener('submit', function (event) { if (problem(currency()) !== null) { event.preventDefault(); update({ type: 'input' }); } else { submit.disabled = true; } });
        update();
    })();
</script>
@endsection
