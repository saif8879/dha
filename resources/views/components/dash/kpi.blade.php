@props(['icon', 'label', 'path', 'data', 'format' => 'number', 'comparison', 'note' => null, 'hint' => null, 'tone' => 'blue', 'href' => null])
@php
    $tag = $href ? 'a' : 'div';
    $text = $format === 'rupees' ? '₹'.\App\Support\IndianNumber::format($data['value'] / 100) : \App\Support\IndianNumber::format($data['value']);
@endphp
<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class(['dash-card', 'dash-kpi']) }} @if ($hint) title="{{ $hint }}" @endif>
    <span class="dash-kpi-icon is-{{ $tone }}"><x-lucide :name="$icon" size="28" /></span>
    <span class="dash-kpi-body">
        <strong class="dash-kpi-value" data-value="{{ $path }}.value" data-format="{{ $format }}" style="--chars:{{ mb_strlen($text) }}">{{ $text }}</strong>
        <span class="dash-kpi-label">{{ $label }}</span>
    </span>
    <span class="dash-kpi-foot">
        <x-dash.trend :path="$path" :data="$data" :comparison="$comparison" />
        @if ($note)<span class="dash-kpi-note" data-comparison-label>{{ $note }}</span>@endif
    </span>
</{{ $tag }}>
