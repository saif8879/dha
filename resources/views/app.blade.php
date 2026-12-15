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
            <meta name="description" content="{{ match ($page['component']) {
                'Website/Pricing' => 'Dhanode plans and prices. Every plan includes credits for normal use, and you can top up anytime.',
                'Website/Contact' => 'Talk to the Dhanode team: phone, email, address and a contact form. We reply within one working day.',
                default => 'Dhanode catches every enquiry from WhatsApp, Instagram and Meta ads, replies with trained AI in seconds and keeps following up until the deal closes.',
            } }}">
            @fonts(['inter', 'inter-tight', 'instrument-serif'])
        @else
            @fonts(['instrument-sans'])
        @endif

        @viteReactRefresh
        @vite(['resources/css/app.css', 'resources/js/app.tsx', "resources/js/pages/{$page['component']}.tsx"])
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
        @endif
        <x-inertia::app />
    </body>
</html>
