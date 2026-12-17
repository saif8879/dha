@props(['href', 'icon', 'active' => false, 'soon' => false, 'badge' => null])
<a href="{{ $href }}" {{ $attributes->class(['nav-link', 'active' => $active]) }}>
    @if (in_array($icon, ['whatsapp', 'meta', 'linkedin', 'youtube', 'instagram', 'threads'], true))
        <i class="bi bi-{{ $icon }}" aria-hidden="true"></i>
    @else
        <x-lucide :name="$icon" stroke="1.9" />
    @endif
    <span class="dn-nav-label">{{ $slot }}</span>
    @if ($soon)<span class="badge bg-secondary" title="Coming soon">Soon</span>
    @elseif ($badge)<span class="badge bg-secondary" title="{{ $badge }}">{{ \Illuminate\Support\Str::before($badge, ' ') }}</span>@endif
</a>
