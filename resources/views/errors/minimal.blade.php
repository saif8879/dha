{{--
    The branded error page (404, 403, 419, 429, 500, 503 and any other error Laravel shows as a page).
    It must work when nothing else does: no session, no signed-in user, no database and no Vite build.
    So it uses only inline styles, files from public/ and config values, and plain links instead of route names.
    In the business panel (/admin/...) the main button leads back to the dashboard; on the website it leads home.
--}}
@php
    $inApp = request()->is('admin', 'admin/*', 'super-admin', 'super-admin/*');
    // A wrong address never reaches the session, so the visitor is often unknown here. That is fine: the dashboard asks to sign in.
    $user = rescue(fn () => auth()->user(), null, false);
    $superAdmin = $user ? $user->platform_role === 'super_admin' : request()->is('super-admin', 'super-admin/*');
    [$homeUrl, $homeLabel] = $inApp
        ? [$superAdmin ? '/admin/dashboard' : '/admin/dashboard/owner-dashboard', 'Back to dashboard']
        : ['/', 'Go home'];
    [$helpUrl, $helpLabel] = $inApp ? ['/support', 'Get help'] : ['/contact', 'Contact us'];
    $phone = (string) config('company.phone');
    $email = (string) config('company.email');
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') · Dhanode</title>
    <link rel="icon" href="/assets/images/logo-mark.png?v=2" type="image/png">
    <style>
        * { box-sizing: border-box; }
        html, body { margin: 0; min-height: 100%; }
        body { display: flex; flex-direction: column; min-height: 100vh; color: #0b1b33; background: radial-gradient(60% 50% at 50% 0%, rgba(11, 108, 255, .10), transparent 70%), linear-gradient(180deg, #f7f9fd, #fff); font: 400 17px/1.6 Inter, system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif; -webkit-font-smoothing: antialiased; }
        a { color: inherit; }
        .bar { display: flex; align-items: center; justify-content: space-between; gap: 16px; width: min(1120px, 100% - 32px); margin: 0 auto; padding: 18px 0; }
        .brand { display: inline-flex; align-items: center; gap: 10px; text-decoration: none; font: 800 22px/1 Inter, system-ui, sans-serif; letter-spacing: -.02em; }
        .brand img { display: block; height: 44px; width: auto; }
        .bar-link { font-size: 15px; font-weight: 600; color: #0050d8; text-decoration: none; }
        .bar-link:hover { text-decoration: underline; }
        main { flex: 1; display: grid; place-items: center; padding: 24px 16px 56px; }
        .card { width: min(560px, 100%); padding: clamp(28px, 6vw, 44px); border: 1px solid #e3e9f2; border-radius: 24px; background: #fff; box-shadow: 0 1px 2px rgba(11, 27, 51, .05), 0 30px 60px -36px rgba(11, 27, 51, .35); text-align: center; }
        .code { display: inline-block; margin: 0 0 14px; padding: 5px 14px; border-radius: 999px; background: #eef4ff; color: #0050d8; font: 700 14px/1.3 Inter, system-ui, sans-serif; letter-spacing: .04em; }
        h1 { margin: 0 0 10px; font: 800 clamp(28px, 5vw, 38px)/1.15 Inter, system-ui, sans-serif; letter-spacing: -.03em; }
        .msg { margin: 0 auto 8px; max-width: 440px; color: #56637a; }
        .hint { margin: 0 auto; max-width: 440px; color: #56637a; font-size: 15px; }
        .acts { display: flex; flex-wrap: wrap; justify-content: center; gap: 12px; margin-top: 26px; }
        .btn { display: inline-flex; align-items: center; justify-content: center; min-height: 48px; padding: 0 22px; border-radius: 12px; font: 600 16px/1 Inter, system-ui, sans-serif; text-decoration: none; }
        .btn.pri { background: #0b6cff; color: #fff; box-shadow: 0 10px 24px -12px rgba(11, 108, 255, .9); }
        .btn.pri:hover { background: #0050d8; }
        .btn.sec { border: 1px solid #cfdae9; background: #fff; color: #0b1b33; }
        .btn.sec:hover { background: #f7f9fd; }
        a:focus-visible { outline: 3px solid rgba(11, 108, 255, .45); outline-offset: 3px; }
        footer { padding: 0 16px 28px; color: #56637a; font-size: 14px; text-align: center; }
        footer a { color: #0050d8; }
    </style>
</head>
<body>
    <header class="bar">
        <a class="brand" href="/" aria-label="Dhanode home"><img src="/assets/images/logo-full.webp?v=2" alt="Dhanode" width="116" height="121"></a>
        <a class="bar-link" href="{{ $helpUrl }}">{{ $helpLabel }}</a>
    </header>
    <main>
        <div class="card">
            <p class="code">Error @yield('code')</p>
            <h1>@yield('title')</h1>
            <p class="msg">@yield('message')</p>
            @hasSection('hint')<p class="hint">@yield('hint')</p>@endif
            <div class="acts">
                @hasSection('primary-action')
                    @yield('primary-action')
                @else
                    <a class="btn pri" href="{{ $homeUrl }}">{{ $homeLabel }}</a>
                @endif
                <a class="btn sec" href="{{ $helpUrl }}">{{ $helpLabel }}</a>
            </div>
        </div>
    </main>
    {{-- email_off: Cloudflare's email hiding otherwise turns the address into "[email protected]" until a script runs. This page needs no scripts. --}}
    <footer>Need help? Call <a href="tel:{{ preg_replace('/\s+/', '', $phone) }}">{{ $phone }}</a> or write to <!--email_off--><a href="mailto:{{ $email }}">{{ $email }}</a><!--/email_off-->.</footer>
</body>
</html>
