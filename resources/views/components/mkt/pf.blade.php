{{-- Platform mark: a small square in the platform's colour with its icon. Always sits next to the platform's name,
     so it is hidden from screen readers (the name is read instead). --}}
@props(['provider', 'size' => 'sm'])
@php
    $icon = ['mixed' => 'share', 'facebook' => 'facebook', 'meta' => 'meta', 'google' => 'google'][$provider] ?? $provider;
    $name = ['instagram' => 'Instagram', 'threads' => 'Threads', 'facebook' => 'Facebook', 'linkedin' => 'LinkedIn', 'youtube' => 'YouTube',
        'meta' => 'Meta', 'google' => 'Google', 'mixed' => 'Several platforms'][$provider] ?? ucfirst($provider);
@endphp
<span {{ $attributes->class(['mkt-pf', 'is-'.$size => (bool) $size]) }} data-pf="{{ $provider }}" title="{{ $name }}" aria-hidden="true"><i class="bi bi-{{ $icon }}"></i></span>
