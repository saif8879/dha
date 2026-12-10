@props([
    'items' => []
])

<div class="activity-timeline">
    @forelse($items as $item)
        <div class="d-flex gap-3 mb-3 pb-3 border-bottom border-light">
            <div class="bg-light text-teal rounded-circle d-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px;">
                <i class="bi {{ $item['icon'] ?? 'bi-clock-history' }}"></i>
            </div>
            <div class="flex-grow-1">
                <div class="d-flex align-items-center justify-content-between">
                    <span class="fw-semibold text-navy small">{{ $item['title'] ?? 'Activity' }}</span>
                    <span class="text-muted fs-7" style="font-size: 0.75rem;">{{ $item['time'] ?? 'Just now' }}</span>
                </div>
                <p class="text-muted small mb-0 mt-0.5">{{ $item['description'] ?? '' }}</p>
            </div>
        </div>
    @empty
        <div class="text-center py-4 text-muted small">No recent activity recorded.</div>
    @endforelse
</div>
