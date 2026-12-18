{{-- One number in a KPI strip (.mkt-kpis). A null value shows "Not available" instead of a made-up zero. --}}
@props(['label', 'value' => null, 'hint' => null, 'icon' => null, 'href' => null, 'alert' => false, 'na' => 'Not available'])
@php($tag = $href ? 'a' : 'div')
<{{ $tag }} {{ $attributes->class(['mkt-kpi', 'is-alert' => $alert]) }} @if($href) href="{{ $href }}" @endif>
    <p class="mkt-kpi-label">@if($icon)<i class="bi bi-{{ $icon }}" aria-hidden="true"></i>@endif{{ $label }}</p>
    <p class="mkt-kpi-value">@if($value === null)<span class="mkt-na">{{ $na }}</span>@else{{ $value }}@endif</p>
    @if($hint)<p class="mkt-kpi-hint">{{ $hint }}</p>@endif
    {{ $slot }}
</{{ $tag }}>
