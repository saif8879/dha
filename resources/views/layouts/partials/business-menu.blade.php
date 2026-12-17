{{-- The desktop sidebar and the mobile menu both use this list, so they always show the same items.
     BusinessSidebar decides which pages a person sees (their permissions) and in which order (as they arranged it).
     Double-click a page (double-tap on a phone) to move it up or down or hide it: dhanode-sidebar.js does that and
     saves it for this person. Hidden pages are listed under "Hidden", always right below Settings.
     The page search (dhanode-workspace.js) also reads each page's keywords, and the search-only links below the
     menu: account pages and actions that are not menu pages themselves. They show only as search results. --}}
@php($businessSidebar ??= app(\App\Services\Workspace\BusinessSidebar::class)->build($webPermissionCodes ?? [], null))
@php($navPinned = \App\Services\Workspace\BusinessSidebar::PINNED)
@php($navHiddenPlaced = false)
<div class="dn-nav-tree" data-nav-tree data-nav-save="{{ route('admin.authentication.sidebar-preferences') }}" data-nav-pinned="{{ $navPinned }}" data-nav-layout="{{ json_encode($businessSidebar['layout']) }}" data-nav-standard="{{ json_encode(\App\Services\Workspace\BusinessSidebar::normalize(null)) }}">
@foreach ($businessSidebar['sections'] as $section)
<div @class(['nav-section', 'nav-section-unnamed' => $section['label'] === '']) data-nav-heading="{{ $section['key'] }}" @if (! $loop->first && ! $section['items']) hidden @endif>@if ($section['label'] !== '')<span>{{ $section['label'] }}</span>@else<span class="visually-hidden">Menu</span>@endif</div>
@foreach ($section['items'] as $item)
<x-workspace.nav-item :href="$item['href']" :icon="$item['icon']" :active="$item['active']" :soon="$item['soon']" :badge="$item['badge']" data-nav-key="{{ $item['key'] }}" data-nav-section="{{ $item['section'] }}" data-nav-keywords="{{ $item['keywords'] }}">{{ $item['label'] }}</x-workspace.nav-item>
@if ($item['key'] === $navPinned)
<x-workspace.nav-hidden :items="$businessSidebar['hidden']" :menu="$navMenu ?? 'menu'" />
@php($navHiddenPlaced = true)
@endif
@endforeach
@endforeach
@unless ($navHiddenPlaced)
<x-workspace.nav-hidden :items="$businessSidebar['hidden']" :menu="$navMenu ?? 'menu'" />
@endunless
<template data-nav-options-template>
    <div class="dn-nav-options" role="group" data-nav-options>
        <button type="button" data-nav-action="up"><x-lucide name="arrow-up" size="16" /><span>Up</span></button>
        <button type="button" data-nav-action="down"><x-lucide name="arrow-down" size="16" /><span>Down</span></button>
        <button type="button" data-nav-action="hide"><x-lucide name="eye-off" size="16" /><span>Hide</span></button>
        <button type="button" class="dn-nav-options-close" data-nav-action="close" aria-label="Close options" title="Close"><x-lucide name="x" size="16" /></button>
    </div>
</template>
<template data-nav-restore-template>
    <button type="button" class="dn-nav-restore" data-nav-restore title="Show in menu"><x-lucide name="eye" size="16" /></button>
</template>
</div>
@if ($businessSidebar['search_only'] ?? [])
<div class="dn-nav-search-only" data-nav-search-only-list>
@foreach ($businessSidebar['search_only'] as $page)
<x-workspace.nav-item :href="$page['href']" :icon="$page['icon']" data-nav-search-only data-nav-keywords="{{ $page['keywords'] }}" hidden>{{ $page['label'] }}</x-workspace.nav-item>
@endforeach
</div>
@endif
