@props(['title', 'subtitle' => null, 'key' => null])
<section {{ $attributes->class(['dash-card', 'dash-panel']) }} @if ($key) data-panel="{{ $key }}" @endif aria-label="{{ $title }}">
    <header class="dash-panel-head">
        <div>
            <h2>{{ $title }} {{ $hint ?? '' }}</h2>
            @if ($subtitle)<p>{{ $subtitle }}</p>@endif
        </div>
        @isset($actions)<div class="dash-panel-actions">{{ $actions }}</div>@endisset
    </header>
    <div class="dash-panel-body">{{ $slot }}</div>
</section>
