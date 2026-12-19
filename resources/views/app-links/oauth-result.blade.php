<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $label }} connection · Dhanode</title>
    <style>
        body{margin:0;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:#f5f5f7;color:#1d1d1f;display:flex;min-height:100vh;align-items:center;justify-content:center}
        main{background:#fff;max-width:420px;margin:24px;padding:32px;border-radius:16px;box-shadow:0 4px 24px rgba(0,0,0,.08);text-align:center}
        h1{font-size:1.25rem;margin:0 0 8px} p{color:#6e6e73;line-height:1.5}
        .ok{color:#1a7f37}.bad{color:#b42318}
        @media (prefers-color-scheme:dark){body{background:#111;color:#eee}main{background:#1c1c1e}p{color:#aaa}}
    </style>
</head>
<body>
<main>
    <h1 class="{{ $result === 'connected' ? 'ok' : ($result === 'cancelled' ? '' : 'bad') }}">
        {{ $result === 'connected' ? $label.' connected' : ($result === 'cancelled' ? 'Connection cancelled' : 'Connection failed') }}
    </h1>
    <p>{{ $message }}</p>
    @include('partials.app-return')
    <p>{{ empty($appReturn) ? 'You can close this page and return to the Dhanode app.' : 'Or close this page and switch back to the Dhanode app.' }} The screen refreshes when you return.</p>
</main>
</body>
</html>
