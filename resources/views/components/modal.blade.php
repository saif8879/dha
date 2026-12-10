@props([
    'id',
    'title',
    'size' => 'md', // sm, md, lg, xl
    'footer' => null
])

<div class="modal fade" id="{{ $id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-{{ $size }} modal-dialog-centered">
        <div class="modal-content card-custom overflow-hidden">
            <div class="modal-header border-bottom bg-light">
                <h5 class="modal-title fw-bold text-navy">{{ $title }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                {{ $slot }}
            </div>
            @if(isset($footer))
                <div class="modal-footer border-top bg-light p-3">
                    {{ $footer }}
                </div>
            @endif
        </div>
    </div>
</div>
