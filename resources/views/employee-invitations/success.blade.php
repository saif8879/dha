<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ session('title', $title ?? 'Invitation Accepted') }}</title>
    <style>
        :root{--blue:#0d6efd;--green:#059669;--amber:#d97706;--text:#0f172a;--muted:#64748b;--bg:#eff6ff}
        *{box-sizing:border-box}
        body{font-family:Arial,sans-serif;text-align:center;background:linear-gradient(180deg,#eff6ff,#f8fafc);padding:42px 18px;margin:0;color:var(--text)}
        .card{background:white;max-width:520px;margin:auto;padding:30px 24px;border-radius:22px;box-shadow:0 18px 45px rgba(15,23,42,.12);border:1px solid #dbeafe}
        .icon{width:70px;height:70px;margin:0 auto 16px;border-radius:22px;display:grid;place-items:center;font-size:34px;background:#dcfce7;color:var(--green)}
        .icon.warning{background:#fef3c7;color:var(--amber)}
        h1{margin:0;color:var(--green);font-size:28px;line-height:1.15}
        h1.warning{color:var(--amber)}
        p{color:var(--muted);font-size:15px;line-height:1.6;margin:14px 0 0}
        a{display:inline-block;background:var(--blue);color:white;text-decoration:none;padding:13px 22px;border-radius:12px;font-weight:bold;margin-top:24px}
        .help{font-size:12px;color:#94a3b8;margin-top:18px}
    </style>
</head>
@php
    $pageTitle = session('title', $title ?? 'Invitation Accepted');
    $pageMessage = session('message', $message ?? 'Your account and assigned business access are active. You can now sign in using your email or registered mobile OTP.');
    $pageTone = session('tone', $tone ?? 'success');
    $isWarning = $pageTone === 'warning';
@endphp
<body>
<div class="card">
    <img src="{{ asset('assets/images/logo-full.png') }}" alt="Dhanode - Click. Connect. Continue." width="132" height="137" style="margin-bottom:22px">
    <div class="icon {{ $isWarning ? 'warning' : '' }}">{{ $isWarning ? '!' : '✓' }}</div>
    <h1 class="{{ $isWarning ? 'warning' : '' }}">{{ $pageTitle }}</h1>
    <p>{{ $pageMessage }}</p>
    <a href="{{ url('/login') }}">Continue to Login</a>
    <p class="help">If you still need access, ask your business admin to resend the invitation.</p>
</div>
</body>
</html>
