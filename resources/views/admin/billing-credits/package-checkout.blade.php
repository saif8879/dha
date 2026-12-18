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
                @foreach($summary['tax_lines'] as $tax)
                    <tr><th scope="row" class="fw-normal">{{ $tax['name'] }}</th><td class="text-end">{{ $money($tax['amount_minor']) }}</td></tr>
                @endforeach
            </tbody>
            <tfoot><tr><th scope="row">Total payable</th><td class="text-end fw-bold">{{ $money($summary['total_minor']) }}</td></tr></tfoot>
        </table>
        <p class="small text-muted">
            @if($summary['tax_lines'])Place of supply · {{ $summary['tax_lines'][0]['place_of_supply'] }}. @endif
            <a href="{{ route('admin.business-setup.business-address') }}">Edit billing address</a>
        </p>

        <form method="post" action="{{ route('admin.billing-credits.subscription-change') }}" id="package-payment">
            @csrf
            <input type="hidden" name="plan_id" value="{{ $selection['plan_id'] }}">
            @foreach($selection['add_ons'] as $resource => $quantity)
                <input type="hidden" name="add_ons[{{ $resource }}]" value="{{ $quantity }}">
            @endforeach
            <input type="hidden" name="coupon_code" value="{{ $summary['coupon']['code'] ?? '' }}">
            <input type="hidden" name="quote" value="{{ $summary['quote'] }}">
            <input type="hidden" name="idempotency_key" value="{{ (string) Illuminate\Support\Str::ulid() }}">
            <button type="submit" class="btn btn-navy w-100" @disabled($couponError)>{{ $checkoutAvailable ? 'Continue to payment' : 'Create payment request' }}</button>
            @if($qrAvailable)
                <button type="button" class="btn btn-outline-navy w-100 mt-2" id="show-upi-qr" @disabled($couponError)>Show UPI QR code</button>
            @endif
        </form>
        @if($qrAvailable)
            <section class="mt-3 text-center" aria-label="UPI QR payment">
                <p id="upi-qr-status" class="mb-2" role="status"></p>
                <div id="upi-qr-panel" hidden>
                    <img id="upi-qr-image" class="img-fluid d-block mx-auto mb-3" width="280" alt="UPI payment QR code">
                    <a id="upi-qr-download" class="btn btn-outline-navy" download>Download QR code</a>
                    <p class="small text-muted mt-2">Scan with a UPI app, or save the image and open it from your UPI app on this phone.</p>
                </div>
                <a id="upi-qr-orders" href="{{ route('admin.billing-credits.orders') }}" hidden>View orders</a>
            </section>
        @endif
    </div>
</div>
@if($qrAvailable)
<script>
    (() => {
        const form = document.querySelector('#package-payment');
        const show = document.querySelector('#show-upi-qr');
        const status = document.querySelector('#upi-qr-status');
        const panel = document.querySelector('#upi-qr-panel');
        const image = document.querySelector('#upi-qr-image');
        const download = document.querySelector('#upi-qr-download');
        const orders = document.querySelector('#upi-qr-orders');
        const hosted = form.querySelector('button[type="submit"]');
        let qr;
        let finished = false;

        function finish(message) {
            finished = true;
            show.hidden = true;
            show.disabled = true;
            panel.hidden = true;
            status.textContent = message;
            orders.hidden = false;
        }

        async function checkPayment(qr) {
            try {
                const response = await fetch(qr.status_url, { headers: { Accept: 'application/json' }, cache: 'no-store' });
                if (response.ok) {
                    const result = await response.json();
                    if (result.status === 'paid') {
                        finish('Payment confirmed.');
                        return;
                    }
                    if (result.status !== 'pending') {
                        finish(result.status === 'expired' ? 'This QR code has expired. Review the package to start a new payment.' : 'This payment is closed.');
                        return;
                    }
                }
            } catch {
                // A connection interruption can clear on the next status check.
            }
            if (Date.now() >= qr.expires_at * 1000) {
                finish('This QR code has expired. Check your orders if you already paid.');
                return;
            }
            window.setTimeout(() => checkPayment(qr), 3500);
        }

        show.addEventListener('click', async () => {
            show.disabled = true;
            hosted.disabled = true;
            status.textContent = 'Generating UPI QR code…';
            try {
                if (!qr) {
                    const body = new FormData(form);
                    body.set('payment_method', 'upi_qr');
                    const response = await fetch(form.action, { method: 'POST', body, headers: { Accept: 'application/json' } });
                    const result = await response.json().catch(() => ({}));
                    if (!response.ok || !result.image_url) {
                        throw new Error(result.errors?.quote?.[0] || result.message);
                    }
                    qr = result;
                }
                image.onload = () => {
                    if (finished) return;
                    panel.hidden = false;
                    status.textContent = 'Waiting for payment confirmation…';
                    show.hidden = true;
                };
                image.onerror = () => {
                    if (finished) return;
                    show.disabled = false;
                    status.textContent = 'The QR image could not be loaded. Try showing it again.';
                    orders.hidden = false;
                };
                image.removeAttribute('src');
                image.src = qr.image_url;
                download.href = qr.image_url;
                if (!image.dataset.polling) {
                    image.dataset.polling = 'true';
                    checkPayment(qr);
                }
            } catch (error) {
                status.textContent = error.message || 'The QR code could not be loaded. Please try again.';
                show.disabled = false;
                hosted.disabled = Boolean(qr);
            }
        });
    })();
</script>
@endif
@endsection
