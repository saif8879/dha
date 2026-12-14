<!doctype html><html><head><meta charset="utf-8"><meta name="viewport" content="width=device-width"><title>Two-factor security - Dhanode</title><style>body{margin:0;font-family:Segoe UI,Arial;background:radial-gradient(circle at 80% 10%,#174e9d,#061a3a 48%);min-height:100vh;display:grid;place-items:center}.box{width:min(460px,calc(100% - 32px));background:#fff;border-radius:22px;padding:30px;box-shadow:0 25px 80px #0007;margin:24px 0}.brand{font-size:24px;font-weight:900;color:#061a3a}.tag{color:#71809a;font-size:13px;margin:6px 0 18px}.field{margin:14px 0}.field label{display:block;font-size:12px;font-weight:700;margin-bottom:6px}.field input{width:100%;box-sizing:border-box;border:1px solid #dbe4f0;border-radius:11px;padding:13px;font-size:16px;letter-spacing:2px}.btn{width:100%;border:0;border-radius:11px;padding:13px;background:#1677ff;color:#fff;font-weight:800;margin-top:6px;cursor:pointer}.btn.grey{background:#eef2f7;color:#334155}.btn.red{background:#b91c1c}.err{color:#b91c1c;background:#fee2e2;padding:10px;border-radius:9px;font-size:13px;margin-bottom:10px}.ok{color:#065f46;background:#d1fae5;padding:10px;border-radius:9px;font-size:13px;margin-bottom:10px}.note{color:#475569;font-size:13px;line-height:1.5}.qr{text-align:center;margin:14px 0}.key{font-family:Consolas,monospace;background:#f1f5f9;border-radius:9px;padding:10px;text-align:center;word-break:break-all;font-size:14px}.codes{display:grid;grid-template-columns:1fr 1fr;gap:6px;font-family:Consolas,monospace;background:#fff7ed;border:1px solid #fed7aa;border-radius:9px;padding:12px;margin:10px 0}ol{padding-left:18px;margin:8px 0}a{color:#1677ff}</style></head><body><div class="box">
<div class="brand" style="display:flex;align-items:center;gap:10px"><img src="{{ asset('assets/images/logo-mark.png') }}" alt="" width="34" height="34"><img src="{{ asset('assets/images/logo-wordmark.png') }}" alt="Dhanode" width="121" height="23"></div><div class="tag">Control center security - authenticator app (two-factor)</div>
@if(session('success'))<div class="ok">{{ session('success') }}</div>@endif
@if(session('error'))<div class="err">{{ session('error') }}</div>@endif
@if($errors->any())<div class="err">{{ $errors->first() }}</div>@endif

@if(!empty($recoveryCodes))
<p class="note"><strong>Save these recovery codes now.</strong> Each one works once if you lose your phone. They will not be shown again.</p>
<div class="codes">@foreach($recoveryCodes as $recoveryCode)<div>{{ $recoveryCode }}</div>@endforeach</div>
@endif

@if($enabled)
<p class="note"><strong>Two-factor is ON.</strong> At every login you enter your password and the 6-digit code from your authenticator app.</p>
<p><a href="{{ route('platform-admin.dashboard') }}">Go to the control center</a></p>
<form method="post" action="{{ route('platform-admin.security.two-factor.destroy') }}">@csrf @method('DELETE')
<div class="field"><label>To turn it off (for example, new phone), enter a current code or a recovery code</label><input name="code" type="text" autocomplete="one-time-code" maxlength="20" required></div>
<button class="btn red" type="submit">Turn off two-factor</button></form>
@else
@if($required)<p class="note"><strong>You must turn this on before using the control center.</strong></p>@endif
<ol class="note"><li>Install Google Authenticator or Microsoft Authenticator on your phone.</li><li>Scan this QR code in the app (or type the key).</li><li>Enter the 6-digit code the app shows.</li></ol>
<div class="qr">{!! $qrSvg !!}</div>
<div class="key">{{ $secret }}</div>
<form method="post" action="{{ route('platform-admin.security.two-factor.store') }}">@csrf
<div class="field"><label>6-digit code from the app</label><input name="code" type="text" inputmode="numeric" autocomplete="one-time-code" maxlength="6" required autofocus></div>
<button class="btn" type="submit">Turn on two-factor</button></form>
@endif
<form method="post" action="{{ route('platform-admin.logout') }}" style="margin-top:10px">@csrf<button class="btn grey" type="submit">Log out</button></form>
</div></body></html>
