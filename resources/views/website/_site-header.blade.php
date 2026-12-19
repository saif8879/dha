{{-- The website's top bar for the plain policy pages. Same look as resources/js/website/components/Nav.jsx; the phone menu opens with <details>, so no JavaScript is needed. --}}
@php
    $menu = [
        ['Product', '/#product'],
        ['Solutions', '/#industries'],
        ['Resources', '/resources'],
        ['Pricing', '/pricing'],
        ['Contact', '/contact'],
    ];
    $arrow = '<svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M5 12h14M13 6l6 6-6 6"/></svg>';
    // A signed-in visitor goes back to their workspace instead of seeing "Log in" (same as Nav.jsx).
    $user = rescue(fn () => auth()->user(), null, false);
    [$accountUrl, $accountLabel] = $user
        ? [route($user->platform_role === 'super_admin' ? 'platform-admin.dashboard' : 'admin.dashboard.owner-dashboard', [], false), 'Go to dashboard']
        : ['/login', 'Log in'];
@endphp
<header class="nav static scrolled">
    <div class="nav-bar">
        <a class="brand" href="/" aria-label="Dhanode home"><img src="/assets/images/logo-full.webp?v=2" alt="" width="116" height="121"></a>
        <nav class="links" aria-label="Main">
            <ul>
                @foreach ($menu as [$label, $href])
                    <li><a class="nl" href="{{ $href }}">{{ $label }}</a></li>
                @endforeach
            </ul>
        </nav>
        <div class="acts">
            <a class="btn ghost sm login" href="{{ $accountUrl }}">{{ $accountLabel }}</a>
            <a class="btn pri sm" href="/#demo"><span>Book <span class="nav-free">free </span>demo</span>{!! $arrow !!}</a>
            <details class="mnav-d">
                <summary class="burger" aria-label="Menu"><span aria-hidden="true"></span></summary>
                <nav class="mnav open" aria-label="Mobile">
                    <ul class="mlist">
                        @foreach ($menu as [$label, $href])
                            <li><a class="mg" href="{{ $href }}">{{ $label }}<svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M9 6l6 6-6 6"/></svg></a></li>
                        @endforeach
                    </ul>
                    <div class="mnav-acts">
                        <a class="btn pri lg" href="/#demo">Book free demo{!! $arrow !!}</a>
                        <a class="btn sec lg" href="{{ $accountUrl }}">{{ $accountLabel }}</a>
                    </div>
                    <div class="mnav-reach">
                        <a href="tel:{{ preg_replace('/\s+/', '', config('company.phone')) }}"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/></svg>{{ config('company.phone') }}</a>
                        <!--email_off--><a href="mailto:{{ config('company.email') }}"><svg class="i" viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="M3.5 6.5l8.5 6.5 8.5-6.5"/></svg>{{ config('company.email') }}</a><!--/email_off-->
                    </div>
                </nav>
            </details>
        </div>
    </div>
</header>
