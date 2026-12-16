@props(['title', 'description', 'updated' => null, 'version' => null, 'lede' => null])
{{-- Plain public text page. It needs no JavaScript, so app reviewers and search engines can always read it. --}}
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} · Dhanode</title>
    <meta name="description" content="{{ $description }}">
    <link rel="canonical" href="{{ url()->current() }}">
    <link rel="icon" href="/assets/images/logo-mark.png?v=2" type="image/png">
    <style>
        :root { --ink: #0b1b33; --mute: #56637a; --line: #e3e9f2; --blue: #0050d8; --navy: #071630; }
        * { box-sizing: border-box; }
        body { margin: 0; color: var(--ink); background: #fff; font: 400 17px/1.65 Inter, system-ui, "Segoe UI", sans-serif; }
        a { color: var(--blue); }
        a:focus-visible { outline: 3px solid #0b6cff; outline-offset: 3px; border-radius: 4px; }
        .bar { border-bottom: 1px solid var(--line); }
        .bar div, main, footer div { width: min(760px, 100% - 40px); margin: 0 auto; }
        .bar div { display: flex; align-items: center; justify-content: space-between; padding: 12px 0; }
        .brand img { display: block; }
        main { padding: 48px 0 64px; overflow-wrap: anywhere; }
        h1 { margin: 0 0 8px; font-size: clamp(32px, 6vw, 44px); line-height: 1.15; letter-spacing: -.02em; }
        h2 { margin: 40px 0 8px; font-size: 22px; line-height: 1.3; }
        p, ul { margin: 0 0 14px; }
        ul { padding-left: 22px; }
        li { margin-bottom: 6px; }
        .when { color: var(--mute); }
        .lede { margin: 0 0 18px; color: var(--mute); font-size: 19px; }
        h3 { margin: 24px 0 6px; font-size: 18px; }
        .first, .simple { margin: 24px 0; padding: 18px 20px; border-radius: 14px; }
        .first { background: #fff8e6; border: 1px solid #f2dca4; }
        .simple { background: #eef4ff; border: 1px solid #d3e1fb; }
        .first > :last-child, .simple > :last-child { margin-bottom: 0; }
        .simple strong, .first strong { display: block; margin-bottom: 6px; }
        .table { margin: 0 0 16px; overflow-x: auto; border: 1px solid var(--line); border-radius: 12px; }
        table { width: 100%; border-collapse: collapse; font-size: 15.5px; line-height: 1.5; }
        th, td { padding: 10px 12px; text-align: left; vertical-align: top; border-bottom: 1px solid var(--line); }
        th { background: #f5f8fc; font-weight: 600; white-space: nowrap; }
        tr:last-child td { border-bottom: 0; }
        @media (max-width: 560px) { table { min-width: 520px; } }
        .officer { display: grid; grid-template-columns: max-content 1fr; gap: 6px 18px; margin: 0 0 14px; padding: 16px 18px; border: 1px solid var(--line); border-radius: 12px; }
        .officer dt { color: var(--mute); font-size: 14px; font-weight: 600; letter-spacing: .04em; text-transform: uppercase; padding-top: 2px; }
        .officer dd { margin: 0; }
        @media (max-width: 480px) { .officer { grid-template-columns: 1fr; } .officer dd { margin-bottom: 8px; } }
        .others { margin-top: 48px; padding-top: 24px; border-top: 1px solid var(--line); }
        .others ul { columns: 2 220px; padding-left: 18px; }
        button.prefs { padding: 0; border: 0; background: none; color: #fff; font: inherit; font-weight: 600; cursor: pointer; }
        button.prefs:hover { text-decoration: underline; }
        .btn-prefs { min-height: 44px; padding: 0 20px; border: 1.5px solid var(--blue); border-radius: 999px; background: #fff; color: var(--blue); font: 600 16px/1 Inter, system-ui, sans-serif; cursor: pointer; }
        .btn-prefs:hover { background: #eef4ff; }
        .btn-prefs:focus-visible, button.prefs:focus-visible { outline: 3px solid #0b6cff; outline-offset: 3px; }
        footer { color: #b8c4d6; background: var(--navy); font-size: 15px; }
        footer .foot { display: grid; gap: 18px; padding: 32px 0 28px; }
        footer nav, footer .reach { display: flex; flex-wrap: wrap; gap: 8px 24px; width: auto; margin: 0; }
        footer nav a { color: #fff; font-weight: 600; text-decoration: none; }
        footer nav a:hover, footer .reach a:hover { text-decoration: underline; }
        footer .reach a { color: #b8c4d6; text-decoration: none; }
        footer .legal { padding-top: 18px; border-top: 1px solid rgb(255 255 255 / 12%); font-size: 14px; }
    </style>
    @include('website._consent')
</head>
<body>
    <header class="bar"><div>
        <a class="brand" href="/"><img src="/assets/images/logo-full.png" alt="Dhanode - Click. Connect. Continue." width="104" height="108"></a>
        <a href="/">Back to website</a>
    </div></header>
    <main>
        <h1>{{ $title }}</h1>
        @if($lede)<p class="lede">{{ $lede }}</p>@endif
        @if($updated)<p class="when">Last updated: {{ $updated }}@if($version) · Version {{ $version }}@endif</p>@endif
        {{ $slot }}
        @if(array_key_exists((string) request()->route()?->getName(), config('legal.policies')))
        <nav class="others" aria-label="Policies">
            <h2>Our policies</h2>
            <ul>
                @foreach(config('legal.policies') as $route => $name)
                    <li><a href="{{ route($route) }}" @if(url()->current() === route($route)) aria-current="page" @endif>{{ $name }}</a></li>
                @endforeach
            </ul>
        </nav>
        @endif
    </main>
    <footer><div class="foot">
        <nav aria-label="Footer">
            <a href="/">Home</a>
            <a href="{{ route('website.privacy') }}">Privacy policy</a>
            <a href="{{ route('website.terms') }}">Terms</a>
            <a href="{{ route('website.contact-us') }}">Contact</a>
            <a href="{{ route('website.account-deletion-request') }}">Account deletion</a>
            <button type="button" class="prefs" data-cookie-preferences>Cookie preferences</button>
        </nav>
        <div class="reach">
            <a href="tel:{{ preg_replace('/\s+/', '', config('company.phone')) }}">{{ config('company.phone') }}</a>
            <a href="mailto:{{ config('company.email') }}">{{ config('company.email') }}</a>
            <span>{{ config('company.address') }}</span>
        </div>
        <p class="legal">© {{ now()->year }} {{ config('company.name') }}. All rights reserved.</p>
    </div></footer>
</body>
</html>
