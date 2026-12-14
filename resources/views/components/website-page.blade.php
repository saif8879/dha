@props(['title', 'description', 'updated' => null])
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
        .bar div { display: flex; align-items: center; justify-content: space-between; min-height: 68px; }
        .brand { display: flex; align-items: center; gap: 10px; color: var(--ink); font-weight: 800; text-decoration: none; }
        main { padding: 48px 0 64px; overflow-wrap: anywhere; }
        h1 { margin: 0 0 8px; font-size: clamp(32px, 6vw, 44px); line-height: 1.15; letter-spacing: -.02em; }
        h2 { margin: 40px 0 8px; font-size: 22px; line-height: 1.3; }
        p, ul { margin: 0 0 14px; }
        ul { padding-left: 22px; }
        li { margin-bottom: 6px; }
        .when { color: var(--mute); }
        footer { color: #cbd5e1; background: var(--navy); font-size: 15px; }
        footer div { display: flex; flex-wrap: wrap; gap: 8px 22px; padding: 26px 0; }
        footer a { color: #fff; }
    </style>
</head>
<body>
    <header class="bar"><div>
        <a class="brand" href="/"><img src="/assets/images/logo-mark.png?v=2" alt="" width="30" height="30"><img src="/assets/images/logo-wordmark.png" alt="Dhanode" width="105" height="20"></a>
        <a href="/">Back to website</a>
    </div></header>
    <main>
        <h1>{{ $title }}</h1>
        @if($updated)<p class="when">Last updated: {{ $updated }}</p>@endif
        {{ $slot }}
    </main>
    <footer><div>
        <span>© {{ now()->year }} {{ config('company.name') }}</span>
        <a href="{{ route('website.privacy') }}">Privacy policy</a>
        <a href="{{ route('website.terms') }}">Terms</a>
        <a href="{{ route('website.contact-us') }}">Contact</a>
        <a href="{{ route('website.account-deletion-request') }}">Account deletion</a>
    </div></footer>
</body>
</html>
