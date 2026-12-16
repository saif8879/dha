<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        @production
        <!-- Meta Pixel Code -->
        <script>
            !function(f,b,e,v,n,t,s)
            {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
            n.callMethod.apply(n,arguments):n.queue.push(arguments)};
            if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
            n.queue=[];t=b.createElement(e);t.async=!0;
            t.src=v;s=b.getElementsByTagName(e)[0];
            s.parentNode.insertBefore(t,s)}(window, document,'script',
            'https://connect.facebook.net/en_US/fbevents.js');
            fbq('init', '830164313420063');
            fbq('track', 'PageView');
        </script>
        <!-- End Meta Pixel Code -->
        @endproduction

        {{-- Keep the admin dashboard on the light production theme by default. --}}
        <script>
            (function() {
                document.documentElement.classList.remove('dark');
                document.documentElement.style.colorScheme = 'light';
            })();
        </script>

        {{-- Inline style to set the HTML background color based on our theme in app.css --}}
        <style>
            html {
                background-color: #fdfdff;
            }

            html.dark {
                background-color: #fdfdff;
            }
        </style>

        <link rel="icon" href="/assets/images/logo-mark.png?v=2" type="image/png">
        <link rel="apple-touch-icon" href="/assets/images/apple-touch-icon.png">

        @if (str_starts_with($page['component'], 'Website/'))
            @php
                // Search engines and link previews (WhatsApp, LinkedIn, Facebook, X) read these tags.
                $site = rtrim((string) config('app.url'), '/');
                $seo = match ($page['component']) {
                    'Website/Pricing' => ['/pricing', 'Dhanode packages and prices', 'Dhanode plans and prices. Every plan includes credits for normal use, and you can top up anytime.'],
                    'Website/Contact' => ['/contact', 'Contact Dhanode', 'Talk to the Dhanode team: phone, email, address and a contact form. We reply within one working day.'],
                    default => ['/', 'Dhanode: AI WhatsApp CRM that catches every lead', 'Dhanode catches every enquiry from WhatsApp, Instagram and Meta ads, replies with trained AI in seconds and keeps following up until the deal closes.'],
                };
                $ogImage = $site.'/assets/website/og-home.jpg';
                $heroShots = null;
                if ($page['component'] === 'Website/Home') {
                    try {
                        $heroShots = collect([960, 1600, 2400])->mapWithKeys(fn ($w) => [$w => Vite::asset("resources/js/website/assets/shots/dashboard-{$w}.webp")]);
                    } catch (\Throwable) {
                        $heroShots = null; // No build yet (tests): the page still works, only without the early image hint.
                    }
                }
                // Who we are, for search engines. Kept in PHP because Blade reads "@" words as its own commands.
                $jsonLd = $page['component'] === 'Website/Home' ? json_encode([
                    '@context' => 'https://schema.org',
                    '@graph' => [
                        ['@type' => 'Organization', '@id' => $site.'/#organization', 'name' => 'Dhanode', 'legalName' => config('company.name'), 'url' => $site.'/',
                            'logo' => $site.'/assets/images/logo-full.png', 'email' => config('company.email'), 'telephone' => config('company.phone'),
                            'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Pune', 'addressRegion' => 'Maharashtra', 'postalCode' => '411057', 'addressCountry' => 'IN']],
                        ['@type' => 'WebSite', '@id' => $site.'/#website', 'name' => 'Dhanode', 'url' => $site.'/', 'publisher' => ['@id' => $site.'/#organization']],
                    ],
                ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) : null;
            @endphp
            <meta name="description" content="{{ $seo[2] }}">
            <link rel="canonical" href="{{ $site.$seo[0] }}">
            <meta name="theme-color" content="#0b6cff">
            <meta property="og:type" content="website">
            <meta property="og:site_name" content="Dhanode">
            <meta property="og:locale" content="en_IN">
            <meta property="og:url" content="{{ $site.$seo[0] }}">
            <meta property="og:title" content="{{ $seo[1] }}">
            <meta property="og:description" content="{{ $seo[2] }}">
            <meta property="og:image" content="{{ $ogImage }}">
            <meta property="og:image:width" content="1200">
            <meta property="og:image:height" content="630">
            <meta property="og:image:alt" content="The Dhanode CRM Dashboard next to the words: Catch every lead. Reply in 5 seconds.">
            <meta name="twitter:card" content="summary_large_image">
            <meta name="twitter:title" content="{{ $seo[1] }}">
            <meta name="twitter:description" content="{{ $seo[2] }}">
            <meta name="twitter:image" content="{{ $ogImage }}">
            @if ($heroShots)
                {{-- The dashboard picture is the largest thing on the first screen, so the browser fetches it first. --}}
                <link rel="preload" as="image" href="{{ $heroShots[1600] }}" imagesrcset="{{ $heroShots[960] }} 960w, {{ $heroShots[1600] }} 1600w, {{ $heroShots[2400] }} 2400w" imagesizes="(min-width: 1240px) 1160px, calc(100vw - 40px)" fetchpriority="high">
            @endif
            @if ($jsonLd)
                <script type="application/ld+json">{!! $jsonLd !!}</script>
            @endif
            @fonts(['inter', 'inter-tight', 'instrument-serif'])
        @else
            @fonts(['instrument-sans'])
        @endif

        @viteReactRefresh
        {{-- The public website has its own styles and a smaller start file (website.tsx), so it skips the workspace's and opens faster. --}}
        @vite(str_starts_with($page['component'], 'Website/')
            ? ['resources/js/website.tsx', "resources/js/pages/{$page['component']}.tsx"]
            : ['resources/css/app.css', 'resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
        <x-inertia::head>
            <title>{{ config('app.name', 'Dhanode') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        @production
        <noscript>
            <img height="1" width="1" style="display:none"
                src="https://www.facebook.com/tr?id=830164313420063&amp;ev=PageView&amp;noscript=1"
                alt="">
        </noscript>
        @endproduction
        @if ($page['component'] === 'Website/Contact')
            {{-- App reviewers and search engines may read the page without JavaScript. --}}
            <noscript>
                <h1>Contact us</h1>
                @include('website._contact')
                <p><a href="{{ route('website.privacy') }}">Privacy policy</a> · <a href="{{ route('website.terms') }}">Terms</a></p>
            </noscript>
        @elseif ($page['component'] === 'Website/Home')
            {{-- Search engines and visitors without JavaScript still get the main message and the way in. --}}
            <noscript>
                <h1>Catch every lead. Reply in 5 seconds. Never lose money to slow follow-up.</h1>
                <p>{{ $seo[2] }}</p>
                <p><a href="/pricing">Packages and prices</a> · <a href="/contact">Contact us</a> · <a href="/login">Log in</a> · <a href="{{ route('website.privacy') }}">Privacy policy</a> · <a href="{{ route('website.terms') }}">Terms</a></p>
            </noscript>
        @endif
        <x-inertia::app />
    </body>
</html>
