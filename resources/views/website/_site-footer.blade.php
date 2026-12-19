{{-- The website footer for the plain policy pages. Same columns and look as resources/js/website/components/Footer.jsx (links in resources/js/website/data/content.js). --}}
@php
    $icon = fn (string $path): string => '<svg class="i" viewBox="0 0 24 24" aria-hidden="true">'.$path.'</svg>';
    $columns = [
        'product' => ['Product', [
            ['Product tour', '/#product'],
            ['Features', '/#features'],
            ['How it works', '/#how'],
            ['Industries', '/#industries'],
            ['Pricing', '/pricing'],
        ]],
        'company' => ['Company', [
            ['Contact us', route('website.contact-us')],
            ['Book a free demo', '/#demo'],
            ['Start free trial', '/admin/registration-onboarding/registration-start?plan=trial'],
            ['Log in', '/login'],
        ]],
        'resources' => ['Resources', [
            ['Help and guides', route('website.resources')],
            ['FAQ', '/#faq'],
            ['Customer support', '/support'],
            ['Grievance redressal', route('website.grievance')],
            ['Account deletion', route('website.account-deletion-request')],
            ['Cookie preferences', null],
        ]],
        'legal' => ['Legal', [
            ['Privacy Policy', route('website.privacy')],
            ['Terms of Service', route('website.terms')],
            ['Cookie Policy', route('website.cookies')],
            ['Acceptable Use Policy', route('website.acceptable-use')],
            ['Refunds and cancellation', route('website.refunds')],
            ['Copyright and takedown', route('website.copyright')],
        ]],
    ];
    $mapUrl = 'https://www.google.com/maps/search/?api=1&query='.rawurlencode('Wakad, Pune, Maharashtra 411057');
@endphp
<footer class="foot">
    <div class="foot-bg" aria-hidden="true"></div>
    <div class="wrap">
        <div class="fg">
            <div class="fbr">
                <a class="flogo" href="/" aria-label="Dhanode home"><img src="/assets/images/logo-full-dark.webp?v=2" alt="" width="104" height="108"></a>
                <p class="fabout">Capture every lead, reply with trained AI and follow up until the deal is won, all from one CRM.</p>
                <div class="fcta">
                    <a class="btn wht sm" href="/#demo">Book free demo{!! $icon('<path d="M5 12h14M13 6l6 6-6 6"/>') !!}</a>
                    <a class="btn ghb sm" href="/admin/registration-onboarding/registration-start?plan=trial">Start free trial</a>
                </div>
            </div>
            <div class="fcols">
                @foreach ($columns as $id => [$title, $links])
                    <nav class="fcol" aria-labelledby="foot-{{ $id }}">
                        <h2 id="foot-{{ $id }}">{{ $title }}</h2>
                        <ul>
                            @foreach ($links as [$label, $href])
                                <li>
                                    @if ($href === null)
                                        {{-- Opens the cookie choice again (public/assets/website/consent.js). --}}
                                        <button type="button" class="flink" data-cookie-preferences>{{ $label }}</button>
                                    @else
                                        <a class="flink" href="{{ $href }}">{{ $label }}</a>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </nav>
                @endforeach
            </div>
        </div>

        <ul class="freach" aria-label="Contact Dhanode">
            <li><a href="tel:{{ preg_replace('/\s+/', '', config('company.phone')) }}"><span class="fic">{!! $icon('<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1.9.4 1.8.7 2.7a2 2 0 0 1-.5 2.1L8 9.8a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.4c.9.3 1.8.6 2.7.7a2 2 0 0 1 1.7 2z"/>') !!}</span><span><small>Call us</small>{{ config('company.phone') }}</span></a></li>
            <li><!--email_off--><a href="mailto:{{ config('company.email') }}"><span class="fic">{!! $icon('<rect x="3" y="5" width="18" height="14" rx="2.5"/><path d="M3.5 6.5l8.5 6.5 8.5-6.5"/>') !!}</span><span><small>Email us</small>{{ config('company.email') }}</span></a><!--/email_off--></li>
            <li><a href="{{ $mapUrl }}" target="_blank" rel="noopener noreferrer"><span class="fic">{!! $icon('<path d="M12 21s-7-6.2-7-11.5a7 7 0 0 1 14 0C19 14.8 12 21 12 21z"/><circle cx="12" cy="9.5" r="2.5"/>') !!}</span><span><small>Visit us</small>{{ config('company.address') }}</span></a></li>
        </ul>

        <div class="fl">
            <p>© {{ now()->year }} {{ config('company.name') }}. All rights reserved.</p>
            <a class="ftop" href="#page-top">Back to top{!! $icon('<path d="M12 19V5M6 11l6-6 6 6"/>') !!}</a>
        </div>
    </div>
    <p class="fword" aria-hidden="true">Dhanode</p>
</footer>
