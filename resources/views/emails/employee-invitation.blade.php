<div style="font-family:Arial;max-width:600px;margin:auto;border:1px solid #e2e8f0;border-radius:16px;overflow:hidden">
<div style="background:#0d6efd;color:white;padding:24px"><h1 style="margin:0">Welcome to Dhanode</h1></div>
<div style="padding:28px">
<p>Hello {{ $invitee['name'] ?? 'Team Member' }},</p>
<p><b>{{ $business->name }}</b> invited you to join their Dhanode workspace as <b>{{ $invitee['designation'] ?? $role->name }}</b>.</p>
@if($existingAccount ?? false)
<p>Accept the invitation to add this business and its assigned role to your existing Dhanode account.</p>
@else
<p>Accept the invitation to register your mobile number, activate your account and receive access for the assigned role.</p>
@endif
<p style="text-align:center;margin:30px"><a href="{{ $acceptUrl }}" style="background:#0d6efd;color:white;padding:14px 22px;border-radius:9px;text-decoration:none;font-weight:bold">Accept Team Invitation</a></p>
<p style="font-size:12px;color:#64748b">This secure link expires in 7 days and can be used only once. If you were not expecting this invitation, ignore this email.</p>
</div></div>