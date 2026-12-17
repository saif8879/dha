{{-- Reminder for owners without an authenticator. Safe to include on any business page (for example the dashboard). --}}
@if(\App\Support\TwoFactorReminder::due(auth()->user()))
<div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2" role="status" data-two-factor-reminder>
    <div><i class="bi bi-shield-lock me-1" aria-hidden="true"></i><strong>Protect your account with two-factor sign-in.</strong> Turn on an authenticator app, so a code sent to your email or phone is not enough for someone else to sign in.</div>
    <div class="d-flex flex-wrap gap-2">
        <a class="btn btn-sm btn-navy" href="{{ route('admin.authentication.2fa.setup') }}">Turn on two-factor</a>
        <form method="post" action="{{ route('admin.authentication.2fa.reminder.dismiss') }}">@csrf<button class="btn btn-sm btn-light">Remind me in {{ \App\Support\TwoFactorReminder::HIDE_DAYS }} days</button></form>
    </div>
</div>
@endif
