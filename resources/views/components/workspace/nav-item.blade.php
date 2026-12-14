@props(['href', 'icon', 'active' => false, 'soon' => false])
<a href="{{ $href }}" {{ $attributes->class(['nav-link', 'active' => $active]) }}>
    @if ($icon === 'whatsapp' || $icon === 'meta')
        <i class="bi bi-{{ $icon }}" aria-hidden="true"></i>
    @else
        <x-lucide :name="$icon" stroke="1.9" />
    @endif
    <span class="dn-nav-label">{{ $slot }}</span>
    @if ($soon)<span class="badge bg-secondary" title="Coming soon">Soon</span>@endif
</a>
