{{-- Tabs between the FB & Insta Ads pages, in groups: what you run, where it runs, the leads it brings, and how it went. --}}
@include('admin.meta-ads._assets')
<nav aria-label="FB &amp; Insta Ads pages">
    <ul class="nav mkt-subnav mads-subnav">
        @foreach([
            [['admin.meta-ads.campaign-list', 'Campaigns', ['admin.meta-ads.campaign-list', 'admin.meta-ads.create-edit-campaign', 'admin.meta-ads.wizard.*']],
             ['admin.meta-ads.ad-sets', 'Ad sets', ['admin.meta-ads.ad-sets']],
             ['admin.meta-ads.ads', 'Ads', ['admin.meta-ads.ads']],
             ['admin.meta-ads.ad-creatives', 'Ad creatives', ['admin.meta-ads.ad-creatives']]],
            [['admin.meta-ads.social-accounts', 'Facebook & Instagram', ['admin.meta-ads.social-accounts', 'admin.meta-ads.connect-facebook-instagram']],
             ['admin.meta-ads.ad-accounts', 'Ad accounts', ['admin.meta-ads.ad-accounts']]],
            [['admin.meta-ads.lead-forms-mapping', 'Lead forms', ['admin.meta-ads.lead-forms-mapping']],
             ['admin.meta-ads.ad-lead-events', 'Lead events', ['admin.meta-ads.ad-lead-events']]],
            [['admin.meta-ads.ads-insights-dashboard', 'Results', ['admin.meta-ads.ads-insights-dashboard']],
             ['admin.meta-ads.ad-sync-errors', 'Sync problems', ['admin.meta-ads.ad-sync-errors']]],
        ] as $tabGroup)
            @if(! $loop->first)<li class="mkt-subnav-sep" aria-hidden="true"></li>@endif
            @foreach($tabGroup as [$tabRoute, $tabLabel, $tabActive])
                @php($tabIsActive = request()->routeIs(...$tabActive))
                <li class="nav-item"><a @class(['nav-link', 'active' => $tabIsActive]) @if($tabIsActive) aria-current="page" @endif href="{{ route($tabRoute) }}">{{ $tabLabel }}</a></li>
            @endforeach
        @endforeach
    </ul>
</nav>
