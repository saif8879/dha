@extends('layouts.admin')
@section('content')
@php
    $currency = $summary['currency'];
    $money = fn (int $amount) => \App\Services\Billing\MonthlyBundle::money($amount, $currency);
    $reviewUrl = route('admin.billing-credits.package-checkout', $selection);
@endphp
<x-page-header :title="$summary['plan_name'].' checkout'" :breadcrumbs="['Packages' => route('admin.billing-credits.plan-comparison'), 'Checkout' => '#']"/>

<div class="card" style="max-width: 40rem;">
    <div class="card-body p-4">
        @foreach($errors->all() as $error)
            <div class="alert alert-danger" role="alert">{{ $error }}</div>
        @endforeach
        <form method="post" action="{{ $reviewUrl }}" class="mb-4">
            @csrf
            <label class="form-label" for="package-coupon">Discount code</label>
            <div class="input-group">
                <input id="package-coupon" class="form-control" name="coupon_code" value="{{ $coupon }}" maxlength="50" autocomplete="off" @if($couponError) aria-invalid="true" aria-describedby="coupon-error" @endif>
                <button class="btn btn-outline-navy">Apply</button>
                @if($coupon)<a class="btn btn-outline-secondary" href="{{ $reviewUrl }}">Remove</a>@endif
            </div>
            @if($couponError)<p class="text-danger small mb-0" id="coupon-error" role="alert">{{ $couponError }}</p>@endif
        </form>

        <table class="table align-middle">
            <caption class="visually-hidden">Payment breakdown</caption>
            <tbody>
                @foreach($summary['items'] as $item)
                    <tr><th scope="row" class="fw-normal">{{ $item['name'] }} @if($item['quantity'] > 1) × {{ $item['quantity'] }} @endif</th><td class="text-end">{{ $money($item['amount_minor']) }}</td></tr>
                @endforeach
                @if($summary['coupon'])
                    <tr><th scope="row" class="fw-normal">Discount ({{ $summary['coupon']['code'] }})</th><td class="text-end">{{ $money(-$summary['discount_minor']) }}</td></tr>
                @endif
                <tr class="border-top"><th scope="row">Base price</th><td class="text-end">{{ $money($summary['taxable_minor']) }}</td></tr>
                @if($summary['tax_lines'])
                    <tr><th scope="row">GST ({{ \App\Services\Billing\PackageGst::RATE_PERCENT }}%)</th><td class="text-end">{{ $money($summary['tax_minor']) }}</td></tr>
                    @foreach($summary['tax_lines'] as $tax)
                        <tr class="small text-muted"><th scope="row" class="fw-normal ps-4">{{ $tax['name'] }}</th><td class="text-end">{{ $money($tax['amount_minor']) }}</td></tr>
                    @endforeach
                @else
                    <tr><th scope="row" class="fw-normal">GST</th><td class="text-end">Not charged</td></tr>
                @endif
            </tbody>
            <tfoot><tr><th scope="row">Total payable</th><td class="text-end fw-bold">{{ $money($summary['total_minor']) }}</td></tr></tfoot>
        </table>
        <p class="small text-muted">
            @if($summary['tax_lines'])
                Billed in India, in rupees. Place of supply · {{ $summary['tax_lines'][0]['place_of_supply'] }}.
            @elseif($currency === 'USD')
                Billed outside India, in US dollars. No Indian GST is charged.
            @endif
            <a href="{{ route('admin.business-setup.business-address') }}">Edit billing address</a>
        </p>

        <form method="post" action="{{ route('admin.billing-credits.subscription-change') }}">
            @csrf
            <input type="hidden" name="plan_id" value="{{ $selection['plan_id'] }}">
            @foreach($selection['add_ons'] as $resource => $quantity)
                <input type="hidden" name="add_ons[{{ $resource }}]" value="{{ $quantity }}">
            @endforeach
            <input type="hidden" name="coupon_code" value="{{ $summary['coupon']['code'] ?? '' }}">
            <input type="hidden" name="quote" value="{{ $summary['quote'] }}">
            <input type="hidden" name="idempotency_key" value="{{ (string) Illuminate\Support\Str::ulid() }}">
            <button type="submit" class="btn btn-navy w-100" @disabled($couponError)>{{ $checkoutAvailable ? 'Continue to payment' : 'Create payment request' }}</button>
        </form>
    </div>
</div>
@endsection
