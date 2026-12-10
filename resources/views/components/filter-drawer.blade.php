@props([
    'id' => 'filterDrawer',
    'title' => 'Filter Records'
])

<div class="offcanvas offcanvas-end" tabindex="-1" id="{{ $id }}" aria-labelledby="{{ $id }}Label">
    <div class="offcanvas-header border-bottom">
        <h5 class="offcanvas-title fw-bold text-navy" id="{{ $id }}Label"><i class="bi bi-funnel me-2 text-teal"></i> {{ $title }}</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="offcanvas-body">
        {{ $slot }}
    </div>
    <div class="offcanvas-footer border-top p-3 bg-light d-flex gap-2">
        <button type="submit" class="btn btn-navy flex-grow-1"><i class="bi bi-check2 me-1"></i> Apply Filters</button>
        <button type="reset" class="btn btn-outline-secondary"><i class="bi bi-arrow-counterclockwise"></i></button>
    </div>
</div>
