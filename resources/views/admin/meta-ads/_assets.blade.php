{{-- Styles for every FB & Insta Ads page: the shared marketing design system plus a few form rules (mads- prefix). --}}
@pushOnce('page-styles')
<link rel="stylesheet" href="{{ asset('admin/assets/css/dhanode-marketing.css') }}?v={{ filemtime(public_path('admin/assets/css/dhanode-marketing.css')) }}">
<style>
    .mkt-page .mkt-subnav.mads-subnav .nav-link { padding-left: 9px; padding-right: 9px; }
    .mads-narrow { max-width: 960px; }
    .mads-id { font-family: var(--bs-font-monospace); font-size: 12.5px; color: var(--mkt-muted); overflow-wrap: anywhere; }
    .mads-form .form-label { margin-bottom: 6px; font-size: 13px; font-weight: 700; color: var(--mkt-text); }
    .mads-form .form-text { font-size: 12px; color: var(--mkt-muted); }
    .mads-form .mkt-field-group { margin: 0; padding: 18px; }
    .mads-form .mkt-field-group + .mkt-field-group { margin-top: 0; padding-top: 18px; }
    .mads-group-title { margin: 0 0 4px; font-size: 14px; font-weight: 800; color: var(--mkt-text); }
    .mads-group-hint { margin: 0 0 14px; font-size: 12.5px; color: var(--mkt-muted); }
    .mads-checks { display: flex; flex-wrap: wrap; gap: 8px 22px; }
    .mads-checks .form-check { margin: 0; }
    .mads-cell-sub { display: block; margin-top: 1px; font-size: 12.5px; color: var(--mkt-muted); }
    .mads-pre { white-space: pre-line; }
    .mads-page-list { margin: 0; padding: 0; list-style: none; }
    .mads-page-list li { display: flex; flex-wrap: wrap; align-items: center; gap: 4px 10px; padding: 9px 0; border-top: 1px solid var(--mkt-line); font-size: 13px; }
    .mads-page-list li:first-child { border-top: 0; padding-top: 0; }
    .mads-connect { max-width: 620px; margin: 0 auto; }
    .mads-connect ul { margin: 0; padding-left: 1.1rem; font-size: 13px; color: var(--mkt-muted); }
    .mkt-page .mkt-panel-foot .btn:focus-visible,
    .mkt-page .mkt-panel-head .btn:focus-visible { outline: 2px solid var(--mkt-accent); outline-offset: 2px; }
</style>
@endPushOnce
