@props([
    'title' => 'No Records Found',
    'description' => 'There is no data available to display at this time.',
    'icon' => 'bi-folder2-open',
    'actionUrl' => null,
    'actionLabel' => null
])

<div class="card card-custom p-5 text-center my-4">
    <div class="mb-3">
        <div class="bg-light text-secondary rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 72px; height: 72px;">
            <i class="bi {{ $icon }} fs-1"></i>
        </div>
    </div>
    <h4 class="h5 fw-bold text-navy mb-1">{{ $title }}</h4>
    <p class="text-muted small mx-auto mb-4" style="max-width: 400px;">{{ $description }}</p>
    @if($actionUrl && $actionLabel)
        <div>
            <a href="{{ $actionUrl }}" class="btn btn-navy btn-sm"><i class="bi bi-plus-lg me-1"></i> {{ $actionLabel }}</a>
        </div>
    @endif
</div>
