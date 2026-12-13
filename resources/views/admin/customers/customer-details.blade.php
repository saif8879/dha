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
    <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body text-center p-4">
                <div class="avatar bg-success text-white rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 64px; height: 64px; font-size: 24px;">
                    {{ strtoupper(substr($customer->name ?? 'Customer', 0, 1)) }}
                </div>
                <h5 class="fw-bold text-navy mb-1">{{ $customer->name ?? 'Customer' }}</h5>
                <span class="badge bg-success-subtle text-success border border-success-subtle mb-3">{{ str_replace('_',' ',ucfirst($customer->lifecycle_status)) }}</span>
                
                <div class="text-start border-top pt-3">
                    <div class="mb-2"><small class="text-muted d-block">Public ID</small><span class="badge bg-light text-dark font-monospace">{{ $customer->public_id }}</span></div>
                    <div class="mb-2"><small class="text-muted d-block">Email Address</small><span class="fw-semibold">{{ $customer->email ?: 'Not recorded' }}</span></div>
                    <div class="mb-2"><small class="text-muted d-block">Mobile Number</small><span class="fw-semibold">{{ $customer->mobile ? trim($customer->mobile_country_code.' '.$customer->mobile) : 'Not recorded' }}</span></div>
                    <div><small class="text-muted d-block">Customer Since</small><span class="fw-semibold text-navy">{{ $customer->created_at ? \Illuminate\Support\Carbon::parse($customer->created_at)->format('d M Y') : 'Not recorded' }}</span></div>
                </div>
            </div>
        </div>
    </div>
    
    <div class="col-md-8">
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <x-kpi-card title="Lifetime Value (LTV)" :value="'₹'.number_format($summary['lifetime_minor']/100,2)" trend="Completed services" icon="bi-wallet2" color="primary" />
            </div>
            <div class="col-md-4">
                <x-kpi-card title="Total Services/Orders" :value="$summary['services'].' transactions'" :trend="$summary['completed'].' completed'" icon="bi-bag-check" color="success" />
            </div>
            <div class="col-md-4">
                <x-kpi-card title="Engagement Score" :value="number_format($customer->engagement_score,1)" trend="Live customer score" icon="bi-star" color="warning" />
            </div>
        </div>

        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-clock-history me-2"></i>Quick Nav Actions</h6>
            </div>
            <div class="card-body p-4">
                <div class="row g-3">
                    <div class="col-md-4">
                        <a href="/admin/customers/customer-special-dates/{{ $customer->id ?? 1 }}" class="btn btn-light border w-100 p-3 text-start">
                            <i class="bi bi-calendar-event text-danger fs-4 d-block mb-1"></i>
                            <div class="fw-semibold text-navy">Special Dates</div>
                            <small class="text-muted">Birthdays & Anniversaries</small>
                        </a>
                    </div>
                    <div class="col-md-4">
                        <a href="/admin/customers/customer-services-history/{{ $customer->id ?? 1 }}" class="btn btn-light border w-100 p-3 text-start">
                            <i class="bi bi-receipt text-primary fs-4 d-block mb-1"></i>
                            <div class="fw-semibold text-navy">Service History</div>
                            <small class="text-muted">Purchases & Invoices</small>
                        </a>
                    </div>
                    <div class="col-md-4">
                        <a href="/admin/customers/customer-preferences-consent/{{ $customer->id ?? 1 }}" class="btn btn-light border w-100 p-3 text-start">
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
                <tr><th>Event</th><th>Change</th><th>Updated by</th><th>Timestamp</th></tr>
            </thead>
            <tbody>
                @forelse($statusHistory as $event)
                    @php
                        $old = json_decode($event->old_values ?? '{}', true);
                        $new = json_decode($event->new_values ?? '{}', true);
                    @endphp
                    <tr>
                        <td>{{ str_replace('.', ' · ', ucwords($event->event, '.')) }}</td>
                        <td>{{ data_get($old, 'lifecycle_status', '—') }} → {{ data_get($new, 'lifecycle_status', '—') }}</td>
                        <td>{{ $event->actor_name ?: 'System' }}</td>
                        <td>{{ \App\Support\IndiaTime::show($event->created_at) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-muted text-center">No profile changes recorded yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
