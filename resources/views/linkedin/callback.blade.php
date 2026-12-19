<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>LinkedIn connection · Dhanode</title>
    <style>
        body{margin:0;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:#f3f6f8;color:#1d2226;display:flex;min-height:100vh;align-items:center;justify-content:center}
        main{background:#fff;max-width:420px;margin:24px;padding:32px;border-radius:16px;box-shadow:0 4px 24px rgba(0,0,0,.08);text-align:center}
        .mark{width:56px;height:56px;border-radius:12px;background:#0a66c2;color:#fff;font-weight:700;font-size:28px;display:inline-flex;align-items:center;justify-content:center}
        h1{font-size:1.25rem;margin:16px 0 8px} p{color:#56687a;line-height:1.5}
        .ok{color:#057642}.bad{color:#b24020}
        @media (prefers-color-scheme:dark){body{background:#1d2226;color:#e9e9e9}main{background:#283036}p{color:#b0b7bf}}
    </style>
</head>
<body>
<main>
    <div class="mark" aria-hidden="true">in</div>
    <h1 class="{{ $result === 'connected' ? 'ok' : ($result === 'cancelled' ? '' : 'bad') }}">
        {{ $result === 'connected' ? 'LinkedIn connected' : ($result === 'cancelled' ? 'Connection cancelled' : 'Connection failed') }}
    </h1>
    <p>{{ $message }}</p>
    @include('partials.app-return')
    <p>{{ empty($appReturn) ? 'You can close this page and return to the Dhanode app.' : 'Or close this page and switch back to the Dhanode app.' }} The LinkedIn screen refreshes when you return.</p>
</main>
</body>
</html>
