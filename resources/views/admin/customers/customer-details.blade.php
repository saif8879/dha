@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Customer 360 Profile" 
    subtitle="View complete customer profile, preferences, service history, and special dates"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Customers' => '/admin/customers/customer-list', 'Customer Profile' => '#']"
>
    <x-slot:actions>
        <a href="/admin/customers/customer-preferences-consent/{{ $customer->id ?? 1 }}" class="btn btn-outline-navy btn-sm"><i class="bi bi-shield-check me-1"></i> Consent & Preferences</a>
        <a href="{{ route('admin.customers.edit',$customer->id) }}" class="btn btn-navy btn-sm"><i class="bi bi-pencil me-1"></i> Edit Profile</a>
    </x-slot:actions>
</x-page-header>

@if(session('success'))
    <div class="alert alert-success d-flex align-items-center" role="alert">
        <i class="bi bi-check-circle-fill me-2"></i>
        <div>{{ session('success') }}</div>
    </div>
@endif

<div class="row g-4 mb-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body text-center p-4">
                <div class="avatar bg-success text-white rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 64px; height: 64px; font-size: 24px;">
                    {{ mb_strtoupper(mb_substr($customer->name ?: 'Customer', 0, 1)) }}
                </div>
                <h5 class="fw-bold text-navy mb-1 text-break">{{ $customer->name ?: 'Customer' }}</h5>
                <span class="badge {{ \App\Support\CustomerStatus::badge($customer->lifecycle_status) }} mb-3">{{ \App\Support\CustomerStatus::label($customer->lifecycle_status) }}</span>

                <div class="text-start border-top pt-3">
                    <div class="mb-2"><small class="text-muted d-block">Customer ID</small><span class="badge bg-light text-dark font-monospace text-wrap text-break">{{ $customer->public_id }}</span></div>
                    <div class="mb-2"><small class="text-muted d-block">Email Address</small><span class="fw-semibold text-break">{{ $customer->email ?: 'Not recorded' }}</span></div>
                    <div class="mb-2"><small class="text-muted d-block">Mobile Number</small><span class="fw-semibold">{{ $customer->mobile ? trim($customer->mobile_country_code.' '.$customer->mobile) : 'Not recorded' }}</span></div>
                    <div class="mb-2"><small class="text-muted d-block">Address</small><span class="fw-semibold text-break" style="white-space: pre-line;">{{ filled($customer->address) ? trim($customer->address) : 'Not recorded' }}</span></div>
                    @if(filled($customer->linkedin_profile_url ?? null))
                        <div class="mb-2"><small class="text-muted d-block">LinkedIn profile</small><a href="{{ $customer->linkedin_profile_url }}" target="_blank" rel="noopener noreferrer" class="fw-semibold text-break">{{ $customer->linkedin_profile_url }}</a></div>
                    @endif
                    <div><small class="text-muted d-block">Customer Since</small><span class="fw-semibold text-navy">{{ $customer->created_at ? \Illuminate\Support\Carbon::parse($customer->created_at)->timezone(\App\Support\IndiaTime::ZONE)->format('d M Y') : 'Not recorded' }}</span></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        {{-- Small number cards. Short labels and one line per value so nothing wraps on a laptop or a phone. --}}
        @php
            $stats = [
                ['label' => 'Total spent', 'value' => '₹'.\App\Support\IndianNumber::format($summary['lifetime_minor'] / 100), 'note' => 'Completed services', 'icon' => 'bi-wallet2', 'tone' => 'primary'],
                ['label' => 'Services', 'value' => \App\Support\IndianNumber::format($summary['services']), 'note' => $summary['completed'].' completed', 'icon' => 'bi-bag-check', 'tone' => 'success'],
                ['label' => 'Engagement score', 'value' => number_format((float) $customer->engagement_score, 1), 'note' => 'Higher is better', 'icon' => 'bi-star', 'tone' => 'warning'],
            ];
        @endphp
        <div class="row g-3 mb-4">
            @foreach($stats as $stat)
                <div class="col-md-4">
                    <div class="card card-custom h-100 p-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-3 d-flex align-items-center justify-content-center flex-shrink-0 bg-{{ $stat['tone'] }}-subtle text-{{ $stat['tone'] }}-emphasis" style="width: 44px; height: 44px;"><i class="bi {{ $stat['icon'] }} fs-5"></i></div>
                            <div style="min-width: 0;">
                                <div class="text-muted small fw-medium text-truncate">{{ $stat['label'] }}</div>
                                <div class="h4 fw-bold text-navy mb-0 text-nowrap">{{ $stat['value'] }}</div>
                                <div class="small text-muted text-truncate">{{ $stat['note'] }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-clock-history me-2"></i>Quick Nav Actions</h6>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-4">
                        <a href="/admin/customers/customer-special-dates/{{ $customer->id ?? 1 }}" class="btn btn-light border w-100 h-100 p-3 text-start d-flex flex-column align-items-start">
                            <i class="bi bi-calendar-event text-danger fs-4 d-block mb-1"></i>
                            <div class="fw-semibold text-navy">Special Dates</div>
                            <small class="text-muted">Birthdays & Anniversaries</small>
                        </a>
                    </div>
                    <div class="col-md-4">
                        <a href="/admin/customers/customer-services-history/{{ $customer->id ?? 1 }}" class="btn btn-light border w-100 h-100 p-3 text-start d-flex flex-column align-items-start">
                            <i class="bi bi-receipt text-primary fs-4 d-block mb-1"></i>
                            <div class="fw-semibold text-navy">Service History</div>
                            <small class="text-muted">Purchases & Invoices</small>
                        </a>
                    </div>
                    <div class="col-md-4">
                        <a href="/admin/customers/customer-preferences-consent/{{ $customer->id ?? 1 }}" class="btn btn-light border w-100 h-100 p-3 text-start d-flex flex-column align-items-start">
                            <i class="bi bi-whatsapp text-success fs-4 d-block mb-1"></i>
                            <div class="fw-semibold text-navy">Consent & Opt-ins</div>
                            <small class="text-muted">WhatsApp & Email rules</small>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<div class="card card-custom p-4">
    <h5 class="fw-bold text-navy mb-3"><i class="bi bi-clock-history me-2"></i>Status & profile history</h5>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr><th>What happened</th><th>Details</th><th>Changed by</th><th>When</th></tr>
            </thead>
            <tbody>
                @forelse($statusHistory as $event)
                    <tr>
                        <td class="fw-semibold text-nowrap">{{ $event->title }}</td>
                        <td class="text-break">
                            @forelse($event->changes as $change)
                                <div>{{ $change }}</div>
                            @empty
                                <span class="text-muted">—</span>
                            @endforelse
                        </td>
                        <td>{{ $event->actor_name ?: 'System' }}</td>
                        <td class="text-nowrap">{{ \App\Support\IndiaTime::show($event->created_at) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-muted text-center">No profile changes recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
