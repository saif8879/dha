@extends('layouts.admin')

@section('content')
<x-page-header
    title="Connect an App"
    subtitle="Choose what you want to connect to {{ session('active_business_name') ?: 'this business' }}"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Connected apps' => '/admin/integrations-system/integration-connections', 'Connect' => '#']"
/>

@if(app(\App\Services\Auth\RbacService::class)->isBusinessAdmin(auth()->id(), (int) session('active_business_id')))
    <a class="btn btn-outline-primary mb-3" href="{{ route('google.sync.index') }}">Manage Google imports{{ config('google.ads_enabled') ? ' and campaigns' : '' }}</a>
@endif
<div class="row g-4">
    @foreach([
        ['WhatsApp', 'bi-whatsapp text-success', 'Receive and answer customer messages.', route('admin.whatsapp.connect-whatsapp-account')],
        ['Facebook and Instagram ads', 'bi-facebook text-primary', 'Run Meta ads and receive their leads.', route('admin.meta-ads.connect-facebook-instagram')],
        ['Instagram', 'bi-instagram text-danger', 'Publish posts, Reels and Stories and answer Instagram messages and comments.', route('admin.instagram').'?tab=accounts'],
        ['Threads', 'bi-threads text-body', 'Publish threads and answer replies from Dhanode.', route('admin.threads').'?tab=accounts'],
        ['LinkedIn', 'bi-linkedin text-primary', 'Publish and schedule posts on your LinkedIn profile or company page.', route('admin.linkedin').'#accounts'],
        ['YouTube', 'bi-youtube text-danger', 'Connect your channel and upload videos from Dhanode.', route('admin.youtube.index')],
        ['Google Sheets', 'bi-file-earmark-spreadsheet text-success', 'Authorize read-only access to your spreadsheets.', \App\Services\Auth\GoogleOAuth::configured('sheets') ? route('integrations.google-sheets.redirect') : null],
        ['Google Ads', 'bi-google text-primary', 'Authorize your Google Ads account for this business.', \App\Services\Auth\GoogleOAuth::configured('ads') ? route('integrations.google-ads.redirect') : null],
        ['Zapier', 'bi-lightning text-secondary', 'Use Dhanode with other apps.', null],
        ['Shopify', 'bi-bag text-secondary', 'Bring in orders from your shop.', null],
    ] as [$name, $icon, $text, $url])
    @continue($name === 'Google Ads' && !config('google.ads_enabled'))
    @continue($name === 'YouTube' && !app(\App\Services\Auth\RbacService::class)->allows($webPermissionCodes ?? [], 'videos.create'))
    @continue(in_array($name, ['Instagram', 'Threads'], true) && !app(\App\Services\Auth\RbacService::class)->allows($webPermissionCodes ?? [], 'social.view'))
    <div class="col-md-6 col-xl-4">
        <div class="card card-custom text-center p-4 h-100">
            <i class="bi {{ $icon }} display-4 mb-2"></i>
            <h2 class="h5 fw-bold text-navy">{{ $name }}</h2>
            <p class="text-muted small mb-3">{{ $text }}</p>
            <div class="mt-auto">@if($url)<a class="btn btn-navy btn-sm" href="{{ $url }}">Connect {{ $name }}</a>@else<span class="badge bg-light text-dark border">Not available yet</span>@endif</div>
        </div>
    </div>
    @endforeach
</div>
@endsection
