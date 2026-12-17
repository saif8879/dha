@extends('layouts.admin')
@section('content')
@php($B = \App\Services\Billing\MonthlyBundle::class)
@include('admin.billing-credits._bundle-styles')
<x-page-header title="Wallet" subtitle="One wallet for the whole account. AI replies, images, videos and other AI work share it. ₹1 = 1 credit · $1 = 80 credits." :breadcrumbs="['Dashboard'=>'/admin/dashboard/owner-dashboard','Wallet'=>'#']">
    <x-slot:actions>
        <a class="btn btn-outline-navy btn-sm" href="{{ route('admin.billing-credits.current-plan') }}">My Plan</a>
        <a class="btn btn-navy btn-sm" href="{{ route('admin.billing-credits.buy-credit-pack') }}">Top up</a>
    </x-slot:actions>
</x-page-header>

@if($shortfall)
    <div class="alert alert-warning">This action needs {{ $B::credits((int) session('credit_shortfall_units')) }} more credits. A top-up of {{ $B::money($shortfall['charge_minor'], $shortfall['currency']) }} covers it.</div>
@endif
@if($balance['available'] < $B::rateUnits('ai_reply'))
    <div class="alert alert-danger d-flex gap-2"><i class="bi bi-pause-circle"></i><div><b>AI replies are paused.</b> The wallet has less than {{ $B::credits($B::rateUnits('ai_reply')) }} credit, so new chats go to your team. Top up to turn AI replies back on.</div></div>
@endif

<div class="row g-3 mb-4">
    @php($usedPct = $balance['allowance'] > 0 ? min(100, $balance['used_percent']) : 0)
    <div class="col-sm-6 col-xl-3"><div class="bundle-card bundle-stat h-100"><div class="label">Spendable now</div><div class="value">{{ $B::credits($balance['available']) }}</div><div class="hint">Included + bought, minus running jobs</div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="bundle-card bundle-stat h-100"><div class="label">Included this cycle</div><div class="value">{{ $B::credits($balance['included']) }}</div>
        <div class="bundle-meter my-2 {{ $usedPct >= 100 ? 'is-over' : ($usedPct >= 80 ? 'is-warn' : '') }}" role="progressbar" aria-label="Included credits used" aria-valuenow="{{ $usedPct }}" aria-valuemin="0" aria-valuemax="100"><span style="width:{{ $usedPct }}%"></span></div>
        <div class="hint">{{ $usedPct }}% of {{ $B::credits($balance['allowance']) }} used · used first · end with the cycle</div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="bundle-card bundle-stat h-100"><div class="label">Bought credits</div><div class="value">{{ $B::credits($balance['purchased']) }}</div><div class="hint">Carry forward and never expire</div></div></div>
    <div class="col-sm-6 col-xl-3"><div class="bundle-card bundle-stat h-100"><div class="label">Used this month</div><div class="value">{{ $B::credits($monthUsed) }}</div><div class="hint">{{ $B::credits($balance['reserved']) }} held for running jobs</div></div></div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-5"><div class="bundle-card h-100"><div class="card-header">What uses credits</div><table class="table mb-0"><tbody>
        @foreach($rates as $code => $rate)<tr><td>{{ $rate['name'] }}</td><td class="text-end fw-bold">{{ $B::credits($B::rateUnits($code)) }}</td></tr>@endforeach
    </tbody></table><p class="bundle-note px-3 py-2 mb-0">Example: 4 AI replies = 1 credit. Videos, motion videos, prompt writing, captions, LinkedIn posts and brand ambassadors show their price before you start.</p></div></div>
    <div class="col-lg-7"><div class="bundle-card h-100"><div class="card-header">Credits used by each feature</div><div class="table-responsive"><table class="table align-middle mb-0"><thead class="table-light"><tr><th>Feature</th><th class="text-end">This month</th><th class="text-end">All time</th></tr></thead><tbody>
        @foreach($featureUsage as $row)<tr><td>{{ $row['name'] }}</td><td class="text-end">{{ $B::credits($row['month']) }}</td><td class="text-end">{{ $B::credits($row['total']) }}</td></tr>@endforeach
        </tbody><tfoot><tr class="fw-bold"><td>Total</td><td class="text-end">{{ $B::credits(array_sum(array_column($featureUsage,'month'))) }}</td><td class="text-end">{{ $B::credits(array_sum(array_column($featureUsage,'total'))) }}</td></tr></tfoot></table></div></div></div>
</div>

<div class="bundle-card mb-4"><div class="card-header d-flex justify-content-between align-items-center"><span>Latest transactions</span><a class="btn btn-outline-navy btn-sm" href="{{ route('admin.billing-credits.credit-transactions') }}">See all</a></div>@include('admin.billing-credits._transactions')</div>
<div class="bundle-card"><div class="card-header">Branch usage</div><div class="p-3">@forelse($branchUsage as $row)<div class="d-flex justify-content-between border-bottom py-2"><span>{{ $row['name'] }}</span><strong>{{ $B::credits($row['consumed']) }} credits</strong></div>@empty<p class="text-muted mb-0">No branches or usage yet.</p>@endforelse</div></div>
@endsection
