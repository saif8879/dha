<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dhanode')</title>
    <link rel="icon" type="image/png" href="{{ asset('admin/assets/images/fav.png') }}">
    <link href="{{ asset('admin/assets/vendor/bootstrap.min.css') }}" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('admin/assets/vendor/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('admin/assets/css/auth-premium.css') }}?v=2">
    @stack('styles')
    <link rel="stylesheet" href="{{ asset('admin/assets/css/dhanode-workspace.css') }}?v=1">
</head>
<body class="dn-workspace">
<main class="auth-stage">
    <div class="auth-orb auth-orb-one"></div>
    <div class="auth-orb auth-orb-two"></div>
    <section class="auth-shell">
        <aside class="auth-story">
            <a class="auth-brand" href="{{ url('/') }}" aria-label="Dhanode home">
                <span class="auth-brand-mark"><img src="{{ asset('admin/assets/images/fav.png') }}" alt=""></span>
                <span><img class="auth-brand-word" src="{{ asset('assets/images/logo-wordmark.png') }}" alt="" width="110" height="21"><small>Click. Connect. Continue.</small></span>
            </a>
            <div class="auth-story-copy">
                <span class="eyebrow"><i class="bi bi-stars"></i> AI-powered business workspace</span>
                <h1>@yield('story-title', 'Run your business with clarity.')</h1>
                <p>@yield('story-copy', 'Bring leads, conversations, teams and intelligent automation into one secure workspace.')</p>
                <div class="trust-grid">
                    <div><i class="bi bi-shield-check"></i><span><b>Secure by design</b><small>Protected access and tenant isolation</small></span></div>
                    <div><i class="bi bi-lightning-charge"></i><span><b>Ready in minutes</b><small>A guided setup built for real teams</small></span></div>
                    <div><i class="bi bi-graph-up-arrow"></i><span><b>Built to grow</b><small>One platform for every branch</small></span></div>
                </div>
            </div>
            <div class="auth-story-foot"><span class="pulse-dot"></span> Dhanode systems are ready</div>
        </aside>
        <div class="auth-panel">
            <div class="auth-panel-inner">
                @hasSection('step')
                    <div class="step-head">
                        <div class="step-copy"><span>@yield('step-label')</span><b>@yield('step')</b></div>
                        <div class="step-track"><i style="width:@yield('progress', '14%')"></i></div>
                    </div>
                @endif
                @yield('content')
            </div>
        </div>
    </section>
</main>
<script>
document.querySelectorAll('.otp-input').forEach((input) => {
    input.addEventListener('input', () => input.value = input.value.replace(/\D/g, '').slice(0, 6));
});
document.querySelectorAll('[data-toggle-password]').forEach((button) => {
    button.addEventListener('click', () => {
        const input = document.getElementById(button.dataset.togglePassword);
        input.type = input.type === 'password' ? 'text' : 'password';
        button.querySelector('i').className = input.type === 'password' ? 'bi bi-eye' : 'bi bi-eye-slash';
    });
});
</script>
@stack('scripts')
</body>
</html>
