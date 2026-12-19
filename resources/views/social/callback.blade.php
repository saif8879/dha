<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ ucfirst($provider) }} connection · Dhanode</title>
    <style>
        body{margin:0;font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;background:#f5f5f7;color:#1d1d1f;display:flex;min-height:100vh;align-items:center;justify-content:center}
        main{background:#fff;max-width:420px;margin:24px;padding:32px;border-radius:16px;box-shadow:0 4px 24px rgba(0,0,0,.08);text-align:center}
        .mark{width:56px;height:56px;border-radius:14px;color:#fff;font-weight:700;font-size:26px;display:inline-flex;align-items:center;justify-content:center}
        .instagram{background:linear-gradient(45deg,#f58529,#dd2a7b 50%,#8134af)} .threads{background:#000} .facebook{background:#0866ff}
        select,button{font:inherit;padding:8px;margin:8px 0;max-width:100%} button{color:#fff;background:#0866ff;border:0;border-radius:6px}
        h1{font-size:1.25rem;margin:16px 0 8px} p{color:#6e6e73;line-height:1.5}
        .ok{color:#1a7f37}.bad{color:#b42318}
        @media (prefers-color-scheme:dark){body{background:#111;color:#eee}main{background:#1c1c1e}p{color:#aaa}}
    </style>
</head>
<body>
<main>
    <div class="mark {{ $provider }}" aria-hidden="true">{{ match ($provider) { 'threads' => '@', 'facebook' => 'f', default => 'IG' } }}</div>
    @if ($result === 'select')
        <h1>Connect a Facebook Page</h1>
        <form method="POST" action="{{ route('api.facebook.select-page', absolute: false) }}">
            <input type="hidden" name="selection" value="{{ $selection }}">
            <label for="page_id">Choose the Page you want to publish to</label>
            <select id="page_id" name="page_id" required>
                @foreach ($pages as $page)
                    <option value="{{ $page['id'] }}">{{ $page['name'] }}</option>
                @endforeach
            </select>
            <button type="submit">Connect Page</button>
        </form>
    @else
    <h1 class="{{ $result === 'connected' ? 'ok' : ($result === 'cancelled' ? '' : 'bad') }}">
        {{ $result === 'connected' ? 'Connected' : ($result === 'cancelled' ? 'Connection cancelled' : 'Connection failed') }}
    </h1>
    <p>{{ $message }}</p>
    @include('partials.app-return')
    <p>{{ empty($appReturn) ? 'You can close this page and return to the Dhanode app.' : 'Or close this page and switch back to the Dhanode app.' }} The screen refreshes when you return.</p>
    @endif
</main>
</body>
</html>
