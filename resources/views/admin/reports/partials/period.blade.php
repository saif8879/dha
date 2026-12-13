<nav class="d-flex flex-wrap gap-2 mb-4" aria-label="Report period">
    @foreach($periods as $value => $label)
        <a href="{{ $target }}?period={{ $value }}" class="btn btn-sm {{ (string) $value === $period ? 'btn-navy' : 'btn-light border' }}" @if((string) $value === $period) aria-current="true" @endif>{{ $label }}</a>
    @endforeach
</nav>
