{{-- Instagram, Threads and Social Media pages share this workspace. The script talks only to /api/v1/businesses/{id}/social;
     Instagram and Threads tokens stay on the server. Every action is checked again on the server. --}}
@php
    // Posting needs the app keys on the server. Without them the create button stays off and says why.
    $socialApps = $provider === 'all' ? \App\Models\SocialConnection::PROVIDERS : [$provider];
    $postingReady = collect($socialApps)->contains(fn ($app) => \App\Services\Social\SocialOAuthService::configured($app));
    $notReadyText = $provider === 'all'
        ? 'Instagram and Threads posting is not available yet. We\'ll switch it on soon.'
        : \App\Services\Social\SocialOAuthService::notReadyMessage($provider);
    // Thin dividers group the sections: set-up | publishing | engagement | results | settings.
    $breaks = $breaks ?? match ($provider) {
        'all' => ['compose', 'library'],
        'instagram' => ['posts', 'messages', 'leadads', 'settings'],
        'threads' => ['compose', 'comments', 'analytics'],
        default => [],
    };
@endphp
<div class="mkt-page">
<x-page-header :title="$title" :subtitle="$subtitle">
    <x-slot:actions>
        <button type="button" class="btn btn-outline-secondary" data-so-refresh><i class="bi bi-arrow-clockwise" aria-hidden="true"></i> Refresh</button>
        @if(isset($tabs['compose']) || isset($tabs['reels']))
            @unless($postingReady)<span class="small text-muted" data-so-not-ready>{{ $notReadyText }}</span>@endunless
            <button type="button" class="btn btn-primary so-brand" data-so-goto="{{ isset($tabs['compose']) ? 'compose' : 'posts' }}" data-so-create @disabled(! $postingReady) @unless($postingReady) title="{{ $notReadyText }}" @endunless><i class="bi bi-pencil-square" aria-hidden="true"></i> {{ $provider === 'threads' ? 'Create thread' : 'Create post' }}</button>
        @endif
    </x-slot:actions>
</x-page-header>

<div id="socialWorkspace" class="so-{{ $provider }}" data-business="{{ $webActiveBusiness->public_id }}" data-branch="{{ $webActiveBranch?->public_id }}" data-provider="{{ $provider }}"
     data-result="{{ request('social') }}" data-message="{{ request('message') }}" data-tab="{{ request('tab') }}" data-conversation="{{ request('conversation') }}">
    <div data-so-notice role="status" aria-live="polite"></div>

    <ul class="nav mkt-subnav so-tabs" role="tablist" aria-label="{{ $title }} sections">
        @foreach($tabs as $key => [$label, $icon])
            @if(! $loop->first && in_array($key, $breaks, true))<li class="mkt-subnav-sep" role="presentation" aria-hidden="true"></li>@endif
            <li class="nav-item" role="presentation">
                <button class="nav-link text-nowrap {{ $loop->first ? 'active' : '' }}" id="so-tab-{{ $key }}" data-bs-toggle="pill" data-bs-target="#so-{{ $key }}" data-so-tab="{{ $key }}"
                        type="button" role="tab" aria-controls="so-{{ $key }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">
                    <i class="bi bi-{{ $icon }}" aria-hidden="true"></i> {{ $label }} <span class="badge rounded-pill ms-1 d-none" data-so-count="{{ $key }}"></span>
                </button>
            </li>
        @endforeach
    </ul>

    <div class="tab-content">
        @foreach($tabs as $key => [$label])
            <section id="so-{{ $key }}" class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" role="tabpanel" aria-labelledby="so-tab-{{ $key }}" tabindex="0" data-so-panel="{{ $key }}">
                <div aria-busy="true"><span class="visually-hidden">Loading…</span><div class="mkt-skel-grid"><span class="mkt-skel is-block"></span><span class="mkt-skel is-block"></span><span class="mkt-skel is-block"></span></div></div>
            </section>
        @endforeach
    </div>
</div>

<div class="modal fade" id="soModal" tabindex="-1" aria-labelledby="soModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-scrollable modal-lg"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title h5" id="soModalTitle"></h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body" id="soModalBody"></div>
        <div class="modal-footer"><span class="text-danger small me-auto" id="soModalError" role="alert"></span>
            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button><button type="button" class="btn btn-primary" id="soModalSave">Save</button></div>
    </div></div>
</div>
<div class="toast-container position-fixed bottom-0 end-0 p-3" id="soToasts" style="z-index:1090"></div>
</div>

@push('page-styles')<link rel="stylesheet" href="{{ asset('admin/assets/css/dhanode-marketing.css') }}?v={{ filemtime(public_path('admin/assets/css/dhanode-marketing.css')) }}">@endpush
@push('scripts')<script defer src="{{ asset('admin/assets/js/social-workspace.js') }}?v={{ filemtime(public_path('admin/assets/js/social-workspace.js')) }}"></script>@endpush
