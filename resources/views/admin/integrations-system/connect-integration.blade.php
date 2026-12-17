@extends('layouts.admin')

@section('content')
<x-page-header
    title="Connect an App"
    subtitle="Choose what you want to connect to {{ session('active_business_name') ?: 'this business' }}"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Settings' => '/admin/integrations-system/integration-connections', 'Connect' => '#']"
/>

@php($rbac = app(\App\Services\Auth\RbacService::class))
@if($isAdmin)
    <div class="d-flex flex-wrap gap-2 mb-3">
        <a class="btn btn-outline-primary" href="{{ route('google.sync.index') }}">Manage Google imports{{ config('google.ads_enabled') ? ' and campaigns' : '' }}</a>
        <a class="btn btn-outline-primary" href="#lead-capture"><i class="bi bi-funnel me-1"></i> Get leads from your website, IndiaMART and more</a>
    </div>
@endif
<div class="row g-4">
    {{-- [name, icon, what it does, connect page, button text]. An app that is not ready shows "Coming soon" with the reason. --}}
    @foreach([
        ['WhatsApp', 'bi-whatsapp text-success', 'Receive and answer customer messages.', route('admin.whatsapp.connect-whatsapp-account'), 'Connect WhatsApp'],
        ['Facebook and Instagram ads', 'bi-facebook text-primary', 'Run Facebook and Instagram ads and receive their leads.', route('admin.meta-ads.connect-facebook-instagram'), 'Connect Facebook and Instagram ads'],
        ['Instagram', 'bi-instagram text-danger', 'Publish posts, Reels and Stories and answer Instagram messages and comments.', route('admin.instagram').'?tab=accounts', 'Connect Instagram'],
        ['Threads', 'bi-threads text-body', 'Publish threads and answer replies from Dhanode.', route('admin.threads').'?tab=accounts', 'Connect Threads'],
        ['LinkedIn', 'bi-linkedin text-primary', 'Publish and schedule posts on your LinkedIn profile or company page.', route('admin.linkedin').'#accounts', 'Connect LinkedIn'],
        ['YouTube', 'bi-youtube text-danger', 'Connect your channel and upload videos from Dhanode.', route('admin.youtube.index'), 'Connect YouTube'],
        ['Google Sheets', 'bi-file-earmark-spreadsheet text-success', 'Bring in leads from your Google Sheets.', route('integrations.google-sheets.redirect'), 'Connect Google Sheets'],
        ['Google Ads', 'bi-google text-primary', 'Run and track Google Ads campaigns from Dhanode.', route('integrations.google-ads.redirect'), 'Connect Google Ads'],
        ['Zapier', 'bi-lightning text-secondary', 'Use Dhanode with other apps.', null, null],
        ['Shopify', 'bi-bag text-secondary', 'Bring in orders from your shop.', null, null],
    ] as [$name, $icon, $text, $url, $button])
    @continue($name === 'YouTube' && !$rbac->allows($webPermissionCodes ?? [], 'videos.create'))
    @continue(in_array($name, ['Instagram', 'Threads'], true) && !$rbac->allows($webPermissionCodes ?? [], 'social.view'))
    @php($available = $url && ($ready[$name] ?? false))
    <div class="col-md-6 col-xl-4">
        <div class="card card-custom text-center p-4 h-100 {{ $available ? '' : 'bg-light' }}">
            <i class="bi {{ $icon }} display-4 mb-2 {{ $available ? '' : 'opacity-50' }}"></i>
            <h2 class="h5 fw-bold text-navy">{{ $name }}</h2>
            <p class="text-muted small mb-3">{{ $text }}</p>
            <div class="mt-auto">
                @if($available)
                    <a class="btn btn-navy btn-sm" href="{{ $url }}">{{ $button }}</a>
                @else
                    <span class="badge bg-white text-dark border">Coming soon</span>
                    <p class="small text-muted mt-2 mb-0">{{ $name === 'Google Ads' ? 'You can already get your Google Ads leads with Lead capture below.' : 'We are still setting this up. It is not ready to connect yet.' }}</p>
                @endif
            </div>
        </div>
    </div>
    @endforeach
</div>

<section id="lead-capture" class="card card-custom p-4 mt-4" aria-labelledby="lead-capture-title">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
        <div>
            <h2 id="lead-capture-title" class="h5 fw-bold text-navy mb-1"><i class="bi bi-funnel me-1 text-success"></i> Lead capture</h2>
            <p class="text-muted small mb-0">New enquiries from your website, Google Ads, IndiaMART and Justdial come straight into Leads. Your team gets an alert for each one.</p>
        </div>
        @if($leadCapture)<span class="badge bg-success-subtle text-success px-3 py-2">On</span>@endif
    </div>

    @if(! $isAdmin)
        <p class="small text-muted mb-0 mt-2">Ask the business owner or an admin to turn this on.</p>
    @elseif(! $leadCapture)
        <form method="POST" action="{{ route('admin.integrations-system.lead-capture.enable') }}" class="mt-3">
            @csrf
            <button class="btn btn-emerald"><i class="bi bi-power me-1"></i> Turn on lead capture</button>
            <span class="small text-muted ms-2">You get one private link for each place your leads come from.</span>
        </form>
    @else
        <div class="alert alert-warning small mt-3 mb-3"><i class="bi bi-shield-lock me-1"></i> Keep these links private. Anyone who has a link can send leads to your account.</div>
        @php($sources = [
            'website' => ['Your website', 'bi-globe2', ['Copy the ready form below and paste it into your website page where you want the enquiry form.', 'Or send the link to the person who made your website. The form must send name, mobile, email and message to this link.']],
            'google-ads' => ['Google Ads lead forms', 'bi-google', ['In Google Ads, open your lead form and go to Lead delivery.', 'Paste the link as the Webhook URL and the key below as the Key.', 'Press "Send test data". A test lead appears in Leads.']],
            'indiamart' => ['IndiaMART', 'bi-shop', ['In your IndiaMART seller account, open the CRM integration (Push API) setting.', 'Paste the link in the Push API URL box and save.']],
            'justdial' => ['Justdial', 'bi-telephone', ['Send this link to your Justdial account manager.', 'Ask them to send your Justdial leads to this link.']],
        ])
        <div class="row g-3">
            @foreach($sources as $key => [$title, $icon, $steps])
                <div class="col-lg-6">
                    <div class="border rounded-3 p-3 h-100">
                        <h3 class="h6 fw-bold text-navy"><i class="bi {{ $icon }} me-1"></i> {{ $title }}</h3>
                        <ol class="small text-muted ps-3 mb-2">@foreach($steps as $step)<li>{{ $step }}</li>@endforeach</ol>
                        <label class="form-label small fw-semibold" for="lead-url-{{ $key }}">Link</label>
                        <div class="input-group input-group-sm">
                            <input id="lead-url-{{ $key }}" class="form-control font-monospace" value="{{ $leadUrls[$key] }}" readonly>
                            <button type="button" class="btn btn-outline-secondary" data-copy="#lead-url-{{ $key }}"><i class="bi bi-clipboard"></i> Copy</button>
                        </div>
                        @if($key === 'google-ads')
                            <label class="form-label small fw-semibold mt-2" for="lead-key">Key</label>
                            <div class="input-group input-group-sm">
                                <input id="lead-key" class="form-control font-monospace" value="{{ $leadKey }}" readonly>
                                <button type="button" class="btn btn-outline-secondary" data-copy="#lead-key"><i class="bi bi-clipboard"></i> Copy</button>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <h3 class="h6 fw-bold text-navy mt-4">Ready form for your website</h3>
        <p class="small text-muted">Paste this where you want the form. It works on any website that lets you add HTML.</p>
        <textarea id="lead-snippet" class="form-control font-monospace small" rows="8" readonly>{{ app(\App\Services\Crm\LeadCaptureService::class)->websiteSnippet($leadUrls['website']) }}</textarea>
        <button type="button" class="btn btn-outline-secondary btn-sm mt-2" data-copy="#lead-snippet"><i class="bi bi-clipboard"></i> Copy form</button>

        <div class="d-flex flex-wrap align-items-center gap-2 border-top mt-4 pt-3">
            <span class="small text-muted me-auto">Last lead received: {{ $leadCapture->last_synced_at ? \App\Support\IndiaTime::show($leadCapture->last_synced_at) : 'none yet' }}</span>
            <form method="POST" action="{{ route('admin.integrations-system.lead-capture.regenerate') }}" onsubmit="return confirm('Make new links? The old links stop working at once, so you must update them everywhere.')">
                @csrf
                <button class="btn btn-outline-primary btn-sm"><i class="bi bi-arrow-repeat me-1"></i> Get new links</button>
            </form>
            <form method="POST" action="{{ route('admin.integrations-system.lead-capture.disable') }}" onsubmit="return confirm('Turn off lead capture? The links stop working and new enquiries will not come in.')">
                @csrf @method('DELETE')
                <button class="btn btn-outline-danger btn-sm"><i class="bi bi-power me-1"></i> Turn off</button>
            </form>
        </div>
    @endif
</section>

<script>
document.querySelectorAll('[data-copy]').forEach((button) => button.addEventListener('click', async () => {
    const field = document.querySelector(button.dataset.copy);
    try {
        await navigator.clipboard.writeText(field.value);
    } catch (error) {
        field.select();
        document.execCommand('copy');
    }
    const text = button.innerHTML;
    button.textContent = 'Copied';
    setTimeout(() => { button.innerHTML = text; }, 1500);
}));
</script>
@endsection
