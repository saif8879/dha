@props(['title', 'description', 'updated' => null, 'version' => null, 'lede' => null])
{{--
    Plain public text page (the policies). It needs no JavaScript, so app reviewers and search engines can always read it.
    The top bar, footer and buttons are the website's own (resources/js/website/styles/chrome.css); without a build
    (tests), the page still renders with its own styles below.
--}}
@php
    $policies = config('legal.policies');
    $isPolicy = array_key_exists((string) request()->route()?->getName(), $policies);
    // Only load the website styles once a build includes them, so a server that skipped `npm run build` still shows the page.
    $manifest = public_path('build/manifest.json');
    $built = file_exists(public_path('hot'))
        || (file_exists($manifest) && str_contains((string) file_get_contents($manifest), '"resources/js/website/styles/chrome.css"'));
    // 'On this page': every numbered section of the page, so readers can jump straight to the part they need.
    preg_match_all('/<h2 id="([^"]+)">(.*?)<\/h2>/s', (string) $slot, $found, PREG_SET_ORDER);
    $sections = array_map(fn (array $m): array => ['id' => $m[1], 'label' => trim(html_entity_decode(strip_tags($m[2])))], $found);
    $showToc = count($sections) >= 3;
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · Dhanode</title>
    <meta name="description" content="{{ $description }}">
    <meta name="theme-color" content="#ffffff">
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="icon" href="/assets/images/logo-mark.png?v=2" type="image/png">
    @if ($built)
        @fonts(['inter', 'inter-tight'])
        @vite('resources/js/website/styles/chrome.css')
    @endif
    <style>
        :root { --ink: #0b1b33; --mute: #56637a; --line: #e3e9f2; --link: #0050d8; }
        * { box-sizing: border-box; }
        html { scroll-behavior: smooth; scroll-padding-top: 100px; }
        body { margin: 0; color: var(--ink); background: #fff; font: 400 17px/1.7 Inter, system-ui, "Segoe UI", sans-serif; -webkit-font-smoothing: antialiased; }
        @media (prefers-reduced-motion: reduce) { html { scroll-behavior: auto; } }
        ::selection { background: rgba(11, 108, 255, .18); }

        /* Title area */
        .lp-hero { position: relative; overflow: hidden; padding: clamp(40px, 7vw, 72px) 0 clamp(32px, 5vw, 48px); border-bottom: 1px solid var(--line); background: radial-gradient(60% 120% at 50% -20%, rgba(11, 108, 255, .1), transparent 70%), linear-gradient(180deg, #f7f9fd, #fff); }
        .lp-hero::before { content: ''; position: absolute; inset: 0; background-image: linear-gradient(#e6ecf6 1px, transparent 1px), linear-gradient(90deg, #e6ecf6 1px, transparent 1px); background-size: 56px 56px; -webkit-mask-image: radial-gradient(ellipse 60% 90% at 50% 0%, #000 10%, transparent 70%); mask-image: radial-gradient(ellipse 60% 90% at 50% 0%, #000 10%, transparent 70%); pointer-events: none; }
        .lp-in { position: relative; width: min(1084px, 100% - 40px); margin: 0 auto; }
        .lp-kicker { display: inline-flex; align-items: center; gap: 8px; margin: 0 0 16px; padding: 5px 12px 5px 10px; border: 1px solid #d6e4ff; border-radius: 999px; background: #fff; color: #0050d8; font: 600 13.5px/1.3 Inter, sans-serif; }
        .lp-kicker::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: linear-gradient(135deg, #0b6cff, #38bdf8); box-shadow: 0 0 0 3px rgba(11, 108, 255, .14); }
        h1 { margin: 0; max-width: 820px; font: 800 clamp(34px, 5.6vw, 56px)/1.05 'Inter Tight', Inter, system-ui, sans-serif; letter-spacing: -.035em; text-wrap: balance; }
        .lede { margin: 16px 0 0; max-width: 720px; color: var(--mute); font-size: clamp(17px, 1.6vw, 19px); text-wrap: pretty; }
        .when { display: flex; flex-wrap: wrap; gap: 8px; margin: 22px 0 0; padding: 0; list-style: none; }
        .when li { display: inline-flex; align-items: center; gap: 6px; padding: 6px 12px; border: 1px solid var(--line); border-radius: 999px; background: #fff; color: var(--mute); font-size: 14px; line-height: 1.3; }
        .when li::before { content: ''; width: 6px; height: 6px; border-radius: 50%; background: #16a34a; }

        /* Body: the policy list beside the text on wide screens */
        .lp-body { width: min(1084px, 100% - 40px); margin: 0 auto; padding: clamp(32px, 5vw, 56px) 0 clamp(56px, 8vw, 96px); display: grid; gap: 40px; }
        .lp-doc { min-width: 0; max-width: 760px; overflow-wrap: anywhere; }
        .lp-doc > :first-child { margin-top: 0; }
        @media (min-width: 1024px) {
            .lp-body.has-side { grid-template-columns: 260px minmax(0, 760px); gap: 64px; justify-content: center; }
            .lp-side { order: -1; }
            .lp-side .side-in { position: sticky; top: 104px; max-height: calc(100vh - 124px); overflow-y: auto; overscroll-behavior: contain; display: grid; gap: 16px; padding: 2px; scrollbar-width: thin; }
            .toc-m { display: none; }
        }
        @media (max-width: 1023.98px) { .lp-side .toc { display: none; } }

        .lp-doc a { color: var(--link); text-underline-offset: 3px; text-decoration-thickness: 1px; }
        .lp-doc a:hover { text-decoration-thickness: 2px; }
        a:focus-visible, button:focus-visible { outline: 3px solid rgba(11, 108, 255, .45); outline-offset: 3px; border-radius: 6px; }
        .lp-doc h2 { margin: 48px 0 10px; padding-top: 28px; border-top: 1px solid var(--line); font: 700 clamp(22px, 2.4vw, 26px)/1.25 'Inter Tight', Inter, sans-serif; letter-spacing: -.02em; }
        .lp-doc h3 { margin: 28px 0 6px; font: 700 18.5px/1.35 'Inter Tight', Inter, sans-serif; letter-spacing: -.01em; }
        .lp-doc p, .lp-doc ul, .lp-doc ol { margin: 0 0 14px; }
        .lp-doc ul, .lp-doc ol { padding-left: 22px; }
        .lp-doc li { margin-bottom: 6px; }
        .lp-doc li::marker { color: #8291a8; }
        .lp-doc strong { font-weight: 650; }

        /* Boxes, tables and the officer card */
        .first, .simple { margin: 0 0 24px; padding: 20px 22px; border-radius: 16px; }
        .first { background: #fffaeb; border: 1px solid #f2dca4; }
        .simple { background: #f3f7ff; border: 1px solid #d6e4ff; }
        .first > :last-child, .simple > :last-child { margin-bottom: 0; }
        .simple strong, .first strong { display: block; margin-bottom: 6px; }
        .table { margin: 0 0 18px; overflow-x: auto; border: 1px solid var(--line); border-radius: 14px; box-shadow: 0 1px 2px rgba(11, 27, 51, .04); }
        table { width: 100%; border-collapse: collapse; font-size: 15.5px; line-height: 1.55; }
        th, td { padding: 12px 14px; text-align: left; vertical-align: top; border-bottom: 1px solid var(--line); }
        th { background: #f7f9fd; font-weight: 600; white-space: nowrap; }
        tr:last-child td { border-bottom: 0; }
        @media (max-width: 560px) { table { min-width: 520px; } }
        .officer { display: grid; grid-template-columns: max-content 1fr; gap: 8px 20px; margin: 0 0 16px; padding: 18px 20px; border: 1px solid var(--line); border-radius: 16px; background: #fbfcfe; }
        .officer dt { color: var(--mute); font-size: 13px; font-weight: 600; letter-spacing: .05em; text-transform: uppercase; padding-top: 3px; }
        .officer dd { margin: 0; }
        @media (max-width: 480px) { .officer { grid-template-columns: 1fr; } .officer dd { margin-bottom: 8px; } }
        .btn-prefs { display: inline-flex; align-items: center; min-height: 46px; padding: 0 20px; border: 1px solid #cfdae9; border-radius: 12px; background: #fff; color: var(--ink); font: 600 15.5px/1 Inter, system-ui, sans-serif; box-shadow: 0 1px 2px rgba(11, 27, 51, .06); cursor: pointer; transition: background-color .18s, border-color .18s, transform .18s; }
        .btn-prefs:hover { background: #f7f9fd; border-color: #b4c6e3; transform: translateY(-1px); }

        /* The list of every policy */
        .others { padding: 18px; border: 1px solid var(--line); border-radius: 18px; background: #fbfcfe; }
        .others h2 { margin: 0 0 8px; padding: 0 10px; color: var(--mute); font: 600 12.5px/1.3 Inter, sans-serif; letter-spacing: .06em; text-transform: uppercase; }
        .others ul { margin: 0; padding: 0; list-style: none; display: grid; gap: 2px; }
        .others a { display: block; padding: 8px 10px; border-radius: 10px; color: var(--ink); font-size: 15px; line-height: 1.4; text-decoration: none; transition: background-color .18s, color .18s; }
        .others a:hover { background: #eef4ff; color: #0050d8; }
        .others a[aria-current='page'] { background: #fff; color: #0050d8; font-weight: 600; box-shadow: 0 1px 2px rgba(11, 27, 51, .06), inset 0 0 0 1px #d6e4ff; }
        /* On this page */
        .toc { padding: 18px; border: 1px solid var(--line); border-radius: 18px; background: #fff; }
        .toc h2, .toc-m summary { margin: 0 0 8px; padding: 0 10px; color: var(--mute); font: 600 12.5px/1.3 Inter, sans-serif; letter-spacing: .06em; text-transform: uppercase; }
        .toc ol, .toc-m ol { margin: 0; padding: 0; list-style: none; display: grid; gap: 2px; }
        .toc a, .toc-m a { display: block; padding: 7px 10px; border-radius: 10px; color: var(--ink-2, #33415c); font-size: 14.5px; line-height: 1.4; text-decoration: none; transition: background-color .18s, color .18s; }
        .toc a:hover, .toc-m a:hover { background: #eef4ff; color: #0050d8; }
        .toc-m { margin: 0 0 24px; border: 1px solid var(--line); border-radius: 16px; background: #fbfcfe; }
        .toc-m summary { display: flex; align-items: center; justify-content: space-between; gap: 12px; min-height: 52px; margin: 0; padding: 0 18px; cursor: pointer; list-style: none; }
        .toc-m summary::-webkit-details-marker { display: none; }
        .toc-m summary::after { content: ''; width: 9px; height: 9px; border-right: 2px solid currentColor; border-bottom: 2px solid currentColor; transform: rotate(45deg) translateY(-3px); transition: transform .2s; }
        .toc-m[open] summary::after { transform: rotate(-135deg) translateY(-3px); }
        .toc-m ol { padding: 0 8px 12px; }
        .toc-m a { display: flex; align-items: center; min-height: 44px; padding-block: 6px; }
        .lp-doc .toc-m a { color: var(--ink); text-decoration: none; }
        .lp-doc .toc-m ol { padding-left: 8px; margin: 0; }
        .lp-doc .toc-m li { margin: 0; }
        @media (max-width: 1023.98px) { .others ul { grid-template-columns: repeat(auto-fit, minmax(min(100%, 220px), 1fr)); } .others a { display: flex; align-items: center; min-height: 44px; padding-block: 6px; } }
    </style>
    @include('website._consent')
</head>
<body>
    <span id="page-top"></span>
    @include('website._site-header')
    <main>
        <div class="lp-hero">
            <div class="lp-in">
                <p class="lp-kicker">{{ $isPolicy ? 'Legal' : 'Dhanode' }}</p>
                <h1>{{ $title }}</h1>
                @if($lede)<p class="lede">{{ $lede }}</p>@endif
                @if($updated)
                    <ul class="when" aria-label="About this policy">
                        <li>Last updated: {{ $updated }}</li>
                        @if($version)<li>Version {{ $version }}</li>@endif
                    </ul>
                @endif
            </div>
        </div>
        <div class="lp-body{{ $isPolicy ? ' has-side' : '' }}">
            <article class="lp-doc">
                @if($showToc)
                    <details class="toc-m">
                        <summary>On this page · {{ count($sections) }} sections</summary>
                        <ol>
                            @foreach($sections as $s)<li><a href="#{{ $s['id'] }}">{{ $s['label'] }}</a></li>@endforeach
                        </ol>
                    </details>
                @endif
                {{ $slot }}
            </article>
            @if($isPolicy)
                <aside class="lp-side">
                    <div class="side-in">
                    @if($showToc)
                        <nav class="toc" aria-label="On this page">
                            <h2>On this page</h2>
                            <ol>
                                @foreach($sections as $s)<li><a href="#{{ $s['id'] }}">{{ $s['label'] }}</a></li>@endforeach
                            </ol>
                        </nav>
                    @endif
                    <nav class="others" aria-label="Policies">
                        <h2>Our policies</h2>
                        <ul>
                            @foreach($policies as $route => $name)
                                <li><a href="{{ route($route) }}" @if(url()->current() === route($route)) aria-current="page" @endif>{{ $name }}</a></li>
                            @endforeach
                        </ul>
                    </nav>
                    </div>
                </aside>
            @endif
        </div>
    </main>
    @include('website._site-footer')
</body>
</html>
