@props([
    'title',
    'value',
    'subtext' => null,
    'icon' => 'bi-graph-up',
    'color' => 'navy', // navy, emerald, teal, primary, warning, danger
    'trend' => null, // e.g. +12%
    'trendType' => 'up' // up, down, neutral
])

@php
    $iconBgClasses = [
        'navy' => 'bg-navy text-white',
        'emerald' => 'bg-emerald text-white',
        'teal' => 'bg-teal text-white',
        'primary' => 'bg-primary text-white',
        'warning' => 'bg-warning text-dark',
        'danger' => 'bg-danger text-white',
    ][$color] ?? 'bg-navy text-white';
@endphp

<div class="card card-custom h-100 p-3">
    <div class="d-flex align-items-center justify-content-between gap-3">
        <div style="min-width: 0; overflow-wrap: anywhere;">
            <span class="text-muted small fw-medium text-uppercase tracking-wider d-block mb-1">{{ $title }}</span>
            <h2 class="h3 fw-bold mb-0 text-navy">{{ $value }}</h2>
        </div>
        <div class="rounded-3 d-flex align-items-center justify-content-center p-3 flex-shrink-0 {{ $iconBgClasses }}" style="width: 48px; height: 48px;">
            <i class="bi {{ $icon }} fs-4"></i>
        </div>
    </div>
    @if($trend || $subtext)
        <div class="mt-2.5 pt-2 border-top d-flex align-items-center justify-content-between small">
            @if($trend)
                <span class="{{ $trendType === 'up' ? 'text-success' : ($trendType === 'down' ? 'text-danger' : 'text-muted') }} fw-semibold">
                    <i class="bi {{ $trendType === 'up' ? 'bi-arrow-up-right' : ($trendType === 'down' ? 'bi-arrow-down-right' : 'bi-dash') }}"></i> {{ $trend }}
                </span>
            @endif
            @if($subtext)
                <span class="text-muted ms-auto">{{ $subtext }}</span>
            @endif
        </div>
    @endif
</div>
