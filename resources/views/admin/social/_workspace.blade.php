{{-- Instagram, Threads and Social Media pages share this workspace. The script talks only to /api/v1/businesses/{id}/social;
     Instagram and Threads tokens stay on the server. Every action is checked again on the server. --}}
@php
    // Posting needs the app keys on the server. Without them the create button stays off and says why.
    $socialApps = $provider === 'all' ? \App\Models\SocialConnection::PROVIDERS : [$provider];
    $postingReady = collect($socialApps)->contains(fn ($app) => \App\Services\Social\SocialOAuthService::configured($app));
    $notReadyText = $provider === 'all'
        ? 'Instagram and Threads posting is not available yet. We\'ll switch it on soon.'
        : \App\Services\Social\SocialOAuthService::notReadyMessage($provider);
@endphp
<x-page-header :title="$title" :subtitle="$subtitle">
    <x-slot:actions>
        <button type="button" class="btn btn-outline-primary" data-so-refresh><i class="bi bi-arrow-clockwise"></i> Refresh</button>
        @if(isset($tabs['compose']) || isset($tabs['reels']))
            @unless($postingReady)<span class="small text-muted" data-so-not-ready>{{ $notReadyText }}</span>@endunless
            <button type="button" class="btn btn-primary so-brand" data-so-goto="{{ isset($tabs['compose']) ? 'compose' : 'posts' }}" data-so-create @disabled(! $postingReady) @unless($postingReady) title="{{ $notReadyText }}" @endunless><i class="bi bi-pencil-square"></i> {{ $provider === 'threads' ? 'Create thread' : 'Create post' }}</button>
        @endif
    </x-slot:actions>
</x-page-header>

<div id="socialWorkspace" class="so-{{ $provider }}" data-business="{{ $webActiveBusiness->public_id }}" data-branch="{{ $webActiveBranch?->public_id }}" data-provider="{{ $provider }}"
     data-result="{{ request('social') }}" data-message="{{ request('message') }}" data-tab="{{ request('tab') }}" data-conversation="{{ request('conversation') }}">
    <div data-so-notice role="status" aria-live="polite"></div>

    <ul class="nav nav-pills so-tabs mb-4" role="tablist" aria-label="{{ $title }} sections">
        @foreach($tabs as $key => [$label, $icon])
            <li class="nav-item" role="presentation">
                <button class="nav-link text-nowrap {{ $loop->first ? 'active' : '' }}" id="so-tab-{{ $key }}" data-bs-toggle="pill" data-bs-target="#so-{{ $key }}" data-so-tab="{{ $key }}"
                        type="button" role="tab" aria-controls="so-{{ $key }}" aria-selected="{{ $loop->first ? 'true' : 'false' }}">
                    <i class="bi bi-{{ $icon }}"></i> {{ $label }} <span class="badge rounded-pill ms-1 d-none" data-so-count="{{ $key }}"></span>
                </button>
            </li>
        @endforeach
    </ul>

    <div class="tab-content">
        @foreach($tabs as $key => [$label])
            <section id="so-{{ $key }}" class="tab-pane fade {{ $loop->first ? 'show active' : '' }}" role="tabpanel" aria-labelledby="so-tab-{{ $key }}" tabindex="0" data-so-panel="{{ $key }}">
                <div class="placeholder-glow" aria-busy="true"><span class="placeholder col-4"></span><span class="placeholder col-7 mt-2 d-block"></span><span class="placeholder col-6 mt-2 d-block"></span></div>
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

@push('styles')
<style>
    #socialWorkspace { --so-brand:#e1306c; }
    #socialWorkspace.so-threads { --so-brand:#000; }
    #socialWorkspace.so-all { --so-brand:#6f42c1; }
    [data-bs-theme="dark"] #socialWorkspace.so-threads { --so-brand:#f5f5f5; }
    .so-brand, .so-brand:hover { background:var(--so-brand, #e1306c) !important; border-color:var(--so-brand, #e1306c) !important; color:#fff !important; }
    [data-bs-theme="dark"] .so-threads .so-brand { color:#000 !important; }
    /* Many tabs: they wrap on wide screens and scroll sideways on phones. */
    .so-tabs { gap:.25rem; flex-wrap:nowrap; overflow-x:auto; scrollbar-width:thin; padding-bottom:2px; }
    @media (min-width: 992px) { .so-tabs { flex-wrap:wrap; overflow-x:visible; } }
    .so-tabs .nav-link.active { background:var(--so-brand); color:#fff; }
    [data-bs-theme="dark"] .so-threads .so-tabs .nav-link.active { color:#000; }
    .so-stat { border-left:4px solid var(--so-brand); }
    .so-stat .so-num { font-size:1.6rem; font-weight:700; line-height:1.1; }
    .so-avatar { border-radius:50%; object-fit:cover; background:var(--bs-tertiary-bg); display:inline-flex; align-items:center; justify-content:center; font-weight:600; flex:none; }
    .so-ig-ring { padding:2px; border-radius:50%; background:linear-gradient(45deg,#f58529,#dd2a7b,#8134af); display:inline-flex; }
    .so-ig-ring .so-avatar { border:2px solid var(--bs-body-bg); }
    .so-preview { max-width:420px; margin:auto; border:1px solid var(--bs-border-color); border-radius:12px; background:var(--bs-body-bg); overflow:hidden; font-size:.9rem; }
    .so-preview-head { display:flex; gap:.5rem; align-items:center; padding:.6rem .75rem; }
    .so-preview-media { background:#000; display:flex; align-items:center; justify-content:center; overflow:hidden; position:relative; }
    .so-preview-media img { width:100%; height:100%; object-fit:cover; display:block; }
    .so-preview-media .so-count { position:absolute; top:.5rem; right:.5rem; background:rgba(0,0,0,.6); color:#fff; border-radius:1rem; padding:0 .5rem; font-size:.75rem; }
    .so-preview-text { padding:.6rem .75rem; white-space:pre-wrap; word-break:break-word; }
    .so-story { aspect-ratio:9/16; max-height:520px; }
    .so-thread-line { border-left:2px solid var(--bs-border-color); margin-left:1.1rem; padding-left:1rem; }
    .so-media-list { display:grid; grid-template-columns:repeat(auto-fill,minmax(120px,1fr)); gap:.5rem; }
    .so-media-item { border:1px solid var(--bs-border-color); border-radius:.5rem; overflow:hidden; font-size:.75rem; background:var(--bs-body-bg); }
    .so-media-item .so-thumb { aspect-ratio:1/1; background:var(--bs-tertiary-bg); display:flex; align-items:center; justify-content:center; font-size:1.6rem; color:var(--bs-secondary-color); }
    .so-media-item .so-thumb img { width:100%; height:100%; object-fit:cover; }
    .so-drop { border:2px dashed var(--bs-border-color); border-radius:.5rem; transition:background-color .15s, border-color .15s; }
    .so-drop.so-over { border-color:var(--so-brand); background:var(--bs-tertiary-bg); }
    .so-cal { display:grid; grid-template-columns:repeat(7,minmax(0,1fr)); border:1px solid var(--bs-border-color); border-radius:.5rem; overflow:hidden; }
    .so-cal > div { border-right:1px solid var(--bs-border-color); border-bottom:1px solid var(--bs-border-color); min-height:104px; padding:.35rem; font-size:.8rem; }
    .so-cal .so-cal-head { min-height:auto; font-weight:600; text-align:center; background:var(--bs-tertiary-bg); }
    .so-cal .so-cal-out { opacity:.45; }
    .so-cal .so-cal-today { box-shadow: inset 0 0 0 2px var(--so-brand); }
    .so-chip { display:block; width:100%; text-align:left; border:0; border-radius:4px; padding:2px 6px; margin-top:3px; font-size:.75rem; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; color:#fff; }
    .so-chip.instagram { background:#c13584; } .so-chip.threads { background:#333; } .so-chip.mixed { background:#6f42c1; }
    .so-inbox { display:grid; grid-template-columns:320px 1fr; min-height:560px; border:1px solid var(--bs-border-color); border-radius:.75rem; overflow:hidden; }
    .so-inbox-list { border-right:1px solid var(--bs-border-color); overflow:auto; max-height:640px; }
    .so-inbox-list button { display:flex; gap:.6rem; width:100%; text-align:left; border:0; border-bottom:1px solid var(--bs-border-color); background:transparent; padding:.65rem .75rem; color:inherit; }
    .so-inbox-list button[aria-current="true"] { background:var(--bs-tertiary-bg); }
    .so-thread { display:flex; flex-direction:column; min-width:0; }
    .so-messages { flex:1; overflow:auto; padding:1rem; display:flex; flex-direction:column; gap:.4rem; max-height:460px; }
    .so-bubble { max-width:75%; padding:.45rem .7rem; border-radius:1rem; white-space:pre-wrap; word-break:break-word; }
    .so-bubble.in { align-self:flex-start; background:var(--bs-tertiary-bg); }
    .so-bubble.out { align-self:flex-end; background:var(--so-brand); color:#fff; }
    .so-bubble small { display:block; opacity:.7; font-size:.7rem; margin-top:.15rem; }
    .so-bars { display:flex; align-items:flex-end; gap:3px; height:140px; }
    .so-bars > div { flex:1; background:var(--so-brand); border-radius:3px 3px 0 0; min-height:2px; }
    .so-line { display:block; width:100%; height:140px; color:var(--so-brand); }
    .so-diverge { display:flex; gap:2px; height:120px; }
    .so-diverge > div { flex:1; display:flex; flex-direction:column; min-width:0; }
    .so-diverge > div > span { flex:1; display:flex; }
    .so-diverge .up { align-items:flex-end; border-bottom:1px solid var(--bs-border-color); }
    .so-diverge .down { align-items:flex-start; }
    .so-diverge i { display:block; width:100%; border-radius:2px; }
    .so-diverge .up i { background:var(--bs-success); } .so-diverge .down i { background:var(--bs-danger); }
    .so-post-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(180px,1fr)); gap:.75rem; }
    .so-post-grid .card img { aspect-ratio:1/1; object-fit:cover; }
    @media (max-width: 767.98px) {
        .so-inbox { grid-template-columns:1fr; } .so-inbox.so-open .so-inbox-list { display:none; } .so-inbox:not(.so-open) .so-thread { display:none; }
        .so-cal { grid-template-columns:1fr; } .so-cal .so-cal-head, .so-cal .so-cal-out.so-cal-empty { display:none; } .so-cal > div { min-height:auto; }
    }
    @media (prefers-reduced-motion: reduce) { #socialWorkspace .fade { transition:none; } }
</style>
@endpush
@push('scripts')<script defer src="{{ asset('admin/assets/js/social-workspace.js') }}?v={{ filemtime(public_path('admin/assets/js/social-workspace.js')) }}"></script>@endpush
