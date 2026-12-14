<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dhanode')</title>
    <link rel="icon" type="image/png" href="{{ asset('admin/assets/images/fav.png') }}">
    <link rel="stylesheet" href="{{ asset('admin/assets/vendor/bootstrap.min.css') }}">
    <link rel="stylesheet" href="{{ asset('admin/assets/vendor/bootstrap-icons.min.css') }}">
    <link rel="stylesheet" href="{{ asset('admin/assets/css/auth-entry.css') }}?v=2">
</head>
<body class="auth-entry">
<main class="entry-stage">
    <section class="entry-card @yield('card-class')" aria-labelledby="entry-title">
        <a class="entry-brand" href="{{ url('/') }}" aria-label="Dhanode home">
            <span class="entry-brand-mark"><img src="{{ asset('admin/assets/images/fav.png') }}" alt="" width="38" height="38"></span>
            <img class="entry-brand-word" src="{{ asset('assets/images/logo-wordmark.png') }}" alt="" width="157" height="30">
        </a>
        @yield('content')
    </section>
</main>
<script>
document.querySelectorAll('[data-otp-form]').forEach(form => {
    form.addEventListener('submit', () => {
        const button = form.querySelector('button[type="submit"]');
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        button.querySelector('[data-button-label]').textContent = 'Sending OTP…';
    });
});
window.addEventListener('pageshow', () => {
    document.querySelectorAll('[data-otp-form] button[type="submit"]').forEach(button => {
        button.disabled = false;
        button.removeAttribute('aria-busy');
        button.querySelector('[data-button-label]').textContent = 'Send OTP';
    });
});
</script>
@stack('scripts')
</body>
</html>
