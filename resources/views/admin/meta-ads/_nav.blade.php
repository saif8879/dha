{{-- Links between the FB & Insta Ads pages, so the connect and ad account pages are not reachable only by typing the address. --}}
<ul class="nav nav-pills gap-1 mb-4 flex-nowrap overflow-auto" aria-label="FB & Insta Ads pages">
    @foreach([
        ['admin.meta-ads.campaign-list', 'Campaigns', 'megaphone', 'admin.meta-ads.campaign-list'],
        ['admin.meta-ads.social-accounts', 'Facebook & Instagram', 'facebook', 'admin.meta-ads.social-accounts|admin.meta-ads.connect-facebook-instagram'],
        ['admin.meta-ads.ad-accounts', 'Ad accounts', 'credit-card-2-front', 'admin.meta-ads.ad-accounts'],
        ['admin.meta-ads.ads-insights-dashboard', 'Results', 'graph-up', 'admin.meta-ads.ads-insights-dashboard'],
    ] as [$routeName, $label, $icon, $activeRoutes])
        @php($isActive = request()->routeIs(...explode('|', $activeRoutes)))
        <li class="nav-item"><a class="nav-link text-nowrap {{ $isActive ? 'active' : '' }}" @if($isActive) aria-current="page" @endif href="{{ route($routeName) }}"><i class="bi bi-{{ $icon }} me-1"></i>{{ $label }}</a></li>
    @endforeach
</ul>
