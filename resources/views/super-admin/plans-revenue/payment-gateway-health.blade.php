@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Payment gateways</h4>
        <p class="text-muted small mb-0">These settings show which credentials are configured. Check the provider dashboard for webhook delivery.</p>
    </div>
</div>

<div class="row g-4 mb-4">
    @php($active = app(\App\Services\Billing\CheckoutService::class)->provider())
    @foreach (['razorpay' => app(\App\Services\Payments\RazorpayGateway::class)->configured(), 'instamojo' => config('services.instamojo.enabled') && filled(config('services.instamojo.private_salt'))] as $provider => $configured)
        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-3 p-4">
                <h5 class="fw-bold text-navy mb-2">{{ ucfirst($provider) }}</h5>
                <span class="badge bg-{{ $configured ? 'success' : 'secondary' }} mb-3">
                    {{ $configured ? ($active === $provider ? 'Selected for checkout' : 'Configured') : 'Setup incomplete' }}
                </span>
                <small class="text-muted d-block">Webhook URL <code>{{ url('/api/v1/webhooks/payments/'.$provider) }}</code></small>
            </div>
        </div>
    @endforeach
</div>
@endsection
