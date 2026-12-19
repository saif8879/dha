@props([
    'title',
    'subtitle' => null,
    'breadcrumbs' => [],
    'actions' => null
])
{{-- The top bar pins the page's name (layouts/admin.blade.php), so people always see where they are. --}}
@push('dn-current-page'){{ $title }}@endpush

<div class="dn-page-header d-flex flex-column flex-md-row align-items-md-center justify-content-between mb-4 gap-3">
    <div>
        @if(count($breadcrumbs) > 0)
            @php($breadcrumbs = isset($breadcrumbs['Dashboard']) || ! request()->routeIs('admin.*') ? $breadcrumbs : ['Dashboard' => route('admin.dashboard.owner-dashboard')] + $breadcrumbs)
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small text-muted">
                    @foreach($breadcrumbs as $label => $link)
                        @if($loop->last)
                            <li class="breadcrumb-item active" aria-current="page">{{ $label }}</li>
                        @elseif(blank($link) || $link === '#')
                            <li class="breadcrumb-item">{{ $label }}</li>
                        @else
                            <li class="breadcrumb-item"><a href="{{ $link }}" class="text-decoration-none text-muted">{{ $label }}</a></li>
                        @endif
                    @endforeach
                </ol>
            </nav>
        @endif
        <h1 class="h3 mb-0 fw-bold text-navy">{{ $title }}</h1>
        @if($subtitle)
            <p class="text-muted mb-0 small mt-1">{{ $subtitle }}</p>
        @endif
    </div>
    @if(isset($actions) || $slot->isNotEmpty())
        <div class="d-flex flex-wrap align-items-center gap-2">
            {{ $actions ?? $slot }}
        </div>
    @endif
</div>
