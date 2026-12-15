<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Accept Dhanode Invitation</title>
    <style>
        body{font-family:Arial,sans-serif;background:#f1f5f9;margin:0;padding:24px;color:#0f172a}
        .card{max-width:520px;margin:24px auto;background:#fff;padding:28px;border-radius:18px;box-shadow:0 12px 35px rgba(15,23,42,.1)}
        .brand{color:#0d6efd;font-size:28px;font-weight:800;margin:18px 0 8px}
        .meta{background:#eff6ff;border:1px solid #bfdbfe;border-radius:12px;padding:14px;margin:18px 0}
        label{display:block;font-size:13px;font-weight:700;margin-top:12px}
        input{width:100%;box-sizing:border-box;padding:12px;margin-top:6px;border:1px solid #cbd5e1;border-radius:9px;font-size:15px}
        input[readonly]{background:#f8fafc;color:#475569}
        button{width:100%;padding:13px;margin-top:20px;border:0;border-radius:10px;background:#0d6efd;color:#fff;font-weight:800;font-size:15px}
        .error{background:#fef2f2;color:#b91c1c;padding:12px;border-radius:10px}
        .help{font-size:12px;color:#64748b;line-height:1.5}
    </style>
</head>
<body>
<div class="card">
    <img src="{{ asset('assets/images/logo-full.png') }}" alt="Dhanode - Click. Connect. Continue." width="140" height="145" style="display:block;margin:0 auto">
    <h1 class="brand">Team Invitation</h1>
    <p>You have been invited to join this workspace.</p>
    <div class="meta">
        <strong>{{ $invitation->business_name }}</strong><br>
        Role: {{ $invitation->role_name }}<br>
        @if($invitation->designation)Designation: {{ $invitation->designation }}@endif
    </div>

    @if($errors->any())
        <div class="error">{{ $errors->first() }}</div>
    @endif

    <form method="post" action="{{ route('employee-invitations.accept', $token) }}">
        @csrf
        <label>Email</label>
        <input type="email" value="{{ $invitation->email }}" readonly>

        <label>Full name</label>
        <input name="name" value="{{ old('name', $existingUser->name ?? $invitation->name) }}" required maxlength="100">

        <label>Mobile number (+91)</label>
        <input name="mobile" value="{{ old('mobile', $existingUser->mobile ?? $invitation->mobile) }}"
               inputmode="numeric" pattern="[0-9]{8,15}" required
               @if($existingUser?->mobile) readonly @endif>

        @if(!$existingUser)
            <label>Create password</label>
            <input type="password" name="password" required minlength="8" autocomplete="new-password">
            <label>Confirm password</label>
            <input type="password" name="password_confirmation" required minlength="8" autocomplete="new-password">
        @else
            <p class="help">This email already has a Dhanode account. Accepting will add the assigned business, branches and role to your existing login.</p>
        @endif

        <button type="submit">Accept Invitation & Activate Access</button>
    </form>
    <p class="help">After acceptance, sign in using this email or registered mobile OTP. Access is limited to the assigned role and branches.</p>
</div>
</body>
</html>