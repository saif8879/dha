@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Service & Purchase History" 
    subtitle="Audit log of completed services, active plan subscriptions, and past billing invoices for {{ $customer->first_name ?? 'Customer' }} {{ $customer->last_name ?? '' }}"
    :breadcrumbs="[
        'Dashboard' => '/admin/dashboard/owner-dashboard', 
        'Customers' => '/admin/customers/customer-list', 
        ($customer->first_name ?? 'Profile') => '/admin/customers/customer-details/' . ($id ?? 1),
        'Service History' => '#'
    ]"
>
    <x-slot:actions>
        <a href="/admin/customers/customer-details/{{ $id ?? 1 }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Back to Profile</a>
        <a href="{{ route('admin.customers.services.summary-pdf', $id ?? 1) }}" target="_blank" class="btn btn-navy btn-sm">
            <i class="bi bi-download me-1"></i> Export Statement (PDF)
        </a>
    </x-slot:actions>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-bag-check me-2 text-emerald"></i>Purchased Services & Subscriptions</h6>
        <span class="badge bg-light text-dark fw-normal">{{ count($services) }} Records</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Invoice / Ref ID</th>
                        <th>Service Package</th>
                        <th>Date Purchased</th>
                        <th>Amount Paid</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Receipt</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($services as $svc)
                        <tr>
                            <td class="ps-4">
                                <span class="badge bg-light text-dark font-monospace border">
                                    {{ $svc->service_reference ?? 'INV-'.date('Y').'-'.$svc->id }}
                                </span>
                            </td>
                            <td>
                                <div class="fw-semibold text-navy">{{ $svc->service_name }}</div>
                                <small class="text-muted">Enterprise Tier Activation</small>
                            </td>
                            <td>
                                <span class="text-dark">{{ \Carbon\Carbon::parse($svc->started_at ?? now())->format('d M Y') }}</span>
                            </td>
                            <td>
                                <span class="fw-bold text-success">₹{{ number_format(($svc->amount_minor ?: 0) / 100) }}</span>
                            </td>
                            <td>
                                <span class="badge bg-success-subtle text-success border border-success-subtle">
                                    <i class="bi bi-check-circle me-1"></i> {{ ucfirst($svc->status ?? 'Paid') }}
                                </span>
                            </td>
                            <td class="text-end pe-4">
                                <a href="{{ route('admin.customers.services.pdf', $svc->id) }}" target="_blank" class="btn btn-sm btn-outline-navy px-3" title="Download Official PDF Receipt">
                                    <i class="bi bi-file-earmark-pdf me-1 text-danger"></i> PDF Receipt
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary"></i>
                                <div class="fw-semibold mb-1">No purchased services found for this customer.</div>
                                <small class="text-muted">Services and subscription packages activated for this customer will appear here.</small>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
