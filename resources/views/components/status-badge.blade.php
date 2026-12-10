@props([
    'status' => 'active'
])

@php
    $normalized = strtolower(trim($status));
    $badgeClasses = match($normalized) {
        'active', 'approved', 'verified', 'completed', 'success', 'connected', 'paid' => 'bg-success-subtle text-success border border-success-subtle',
        'pending', 'scheduled', 'in_progress', 'processing' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle',
        'inactive', 'suspended', 'rejected', 'failed', 'revoked', 'unpaid', 'cancelled' => 'bg-danger-subtle text-danger border border-danger-subtle',
        'draft', 'archived' => 'bg-secondary-subtle text-secondary border border-secondary-subtle',
        default => 'bg-primary-subtle text-primary border border-primary-subtle'
    };
@endphp

<span class="badge rounded-pill px-2.5 py-1 fw-medium text-capitalize {{ $badgeClasses }}">
    {{ str_replace('_', ' ', $status) }}
</span>
