{{-- "Hidden": the pages this person took out of the menu. Always right below Settings.
     The pages still open from here, and the eye button puts one back in its place in the menu. --}}
@props(['items' => [], 'menu' => 'menu'])
@php($open = collect($items)->contains('active', true))
<div class="dn-nav-hidden" data-nav-hidden>
    <button type="button" class="nav-link dn-nav-hidden-toggle" data-nav-hidden-toggle aria-expanded="{{ $open ? 'true' : 'false' }}" aria-controls="dnNavHidden-{{ $menu }}">
        <x-lucide name="eye-off" stroke="1.9" />
        <span class="dn-nav-label">Hidden</span>
        <span class="dn-nav-count" data-nav-hidden-count @if (! $items) hidden @endif>{{ count($items) }}</span>
        <x-lucide name="chevron-down" size="16" class="dn-nav-caret" />
    </button>
    <div class="dn-nav-hidden-panel" id="dnNavHidden-{{ $menu }}" data-nav-hidden-panel @unless ($open) hidden @endunless>
        <div data-nav-hidden-list>
            @foreach ($items as $item)
                <div class="dn-nav-hidden-row">
                    <x-workspace.nav-item :href="$item['href']" :icon="$item['icon']" :active="$item['active']" :soon="$item['soon']" :badge="$item['badge']" data-nav-key="{{ $item['key'] }}" data-nav-section="{{ $item['section'] }}" data-nav-keywords="{{ $item['keywords'] ?? '' }}">{{ $item['label'] }}</x-workspace.nav-item>
                    <button type="button" class="dn-nav-restore" data-nav-restore title="Show in menu" aria-label="Show {{ $item['label'] }} in the menu"><x-lucide name="eye" size="16" /></button>
                </div>
            @endforeach
        </div>
        <p class="dn-nav-hidden-empty" data-nav-hidden-empty @if ($items) hidden @endif>Nothing hidden. Double-click a page (double-tap on a phone) to move it or hide it.</p>
        <button type="button" class="dn-nav-reset" data-nav-reset><x-lucide name="rotate-ccw" size="14" /> Reset menu</button>
    </div>
</div>
