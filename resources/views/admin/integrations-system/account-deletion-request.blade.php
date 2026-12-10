@extends('layouts.admin')

@section('content')
<x-page-header
    title="Delete My Account"
    subtitle="Ask for your Dhanode account to be permanently deleted. Nothing is erased for {{ $graceDays }} days, and you can cancel until then."
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Privacy' => route('admin.integrations-system.privacy-data-controls'), 'Account Deletion' => '#']"
>
</x-page-header>

<div class="row justify-content-center">
    <div class="col-md-8">
        @if($errors->any())
            <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
        @endif

        @if($ownedBusinesses)
            <div class="alert alert-danger border-danger" role="alert">
                <h6 class="fw-bold mb-2"><i class="bi bi-building-exclamation me-1"></i> Your whole business will be deleted too</h6>
                <p class="mb-2">You are the owner of
                    @foreach($ownedBusinesses as $name)<strong>{{ $name }}</strong>@if(! $loop->last), @endif @endforeach.
                    Deleting your account also deletes {{ count($ownedBusinesses) > 1 ? 'these businesses' : 'this business' }} for everyone:
                    all leads, customers, WhatsApp conversations, AI training, generated content and connected accounts,
                    and every team member loses access to {{ count($ownedBusinesses) > 1 ? 'them' : 'it' }}.</p>
                <p class="mb-0">
                    @if($active)
                        This happens on <strong>{{ $active['scheduled_deletion_at'] }}</strong> unless you cancel before then.
                    @else
                        This happens {{ $graceDays }} days after you confirm (around <strong>{{ $deletionDate }}</strong> if you confirm today).
                    @endif
                    Invoices and tax records that the law requires us to keep stay, without your personal details.
                </p>
            </div>
        @endif

        @if($active)
            <div class="card border-warning shadow-sm rounded-3">
                <div class="card-body p-4">
                    <div class="text-center py-2 mb-3">
                        <i class="bi bi-hourglass-split text-warning display-3 mb-2 d-block"></i>
                        <h4 class="fw-bold">Account deletion is scheduled</h4>
                        <p class="text-muted mb-0">Requested on {{ $active['requested_at'] }}.</p>
                    </div>
                    <dl class="row mb-3">
                        <dt class="col-sm-5">Deletion date</dt>
                        <dd class="col-sm-7 fw-semibold text-danger">{{ $active['scheduled_deletion_at'] }}</dd>
                        <dt class="col-sm-5">What will be deleted</dt>
                        <dd class="col-sm-7">{{ $active['scope'] === 'account_and_businesses' ? 'Your account and the businesses you own' : 'Your account' }}</dd>
                        <dt class="col-sm-5">Reference</dt>
                        <dd class="col-sm-7 font-monospace small">{{ $active['id'] }}</dd>
                    </dl>
                    <p class="text-muted small">Until that date everything keeps working as usual and you can cancel. After that date the deletion cannot be undone.</p>
                    <form action="{{ route('admin.integrations-system.account-deletion-request.cancel', $active['id']) }}" method="POST" class="d-flex justify-content-between align-items-center pt-3 border-top">
                        @csrf
                        <a href="{{ route('admin.integrations-system.data-exports') }}" class="btn btn-light"><i class="bi bi-download me-1"></i> Export my data first</a>
                        <button type="submit" class="btn btn-navy"><i class="bi bi-arrow-counterclockwise me-1"></i> Cancel deletion</button>
                    </form>
                </div>
            </div>
        @elseif($selfDeleteBlocked)
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-4 text-center">
                    <i class="bi bi-shield-lock text-muted display-4 mb-2 d-block"></i>
                    <h5 class="fw-bold">Super admin accounts cannot be self-deleted</h5>
                    <p class="text-muted mb-0">Platform access is closed by another super admin instead.</p>
                </div>
            </div>
        @else
            <div class="card border-danger shadow-sm rounded-3">
                <div class="card-body p-4">
                    <div class="text-center py-3 mb-3">
                        <i class="bi bi-exclamation-triangle text-danger display-3 mb-2 d-block"></i>
                        <h4 class="fw-bold text-danger">Permanent Account Deletion</h4>
                        <p class="text-muted mb-0">Your account and personal data will be permanently erased after a {{ $graceDays }}-day grace period.
                            During those {{ $graceDays }} days you can keep using Dhanode and cancel the deletion. After that it cannot be undone.</p>
                    </div>

                    @if(! $channels)
                        <div class="alert alert-warning mb-0">Your account has no email address or mobile number to send a confirmation code to. Please add one in your profile first.</div>
                    @else
                        <h6 class="fw-bold text-navy">Step 1 &mdash; Get a confirmation code</h6>
                        <form action="{{ route('admin.integrations-system.account-deletion-request.send-otp') }}" method="POST" class="mb-4">
                            @csrf
                            <div class="mb-3">
                                @foreach($channels as $channel => $masked)
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="channel" id="channel-{{ $channel }}" value="{{ $channel }}" @checked(($otpChannel ?? array_key_first($channels)) === $channel) required>
                                        <label class="form-check-label" for="channel-{{ $channel }}">{{ $channel === 'email' ? 'Email' : 'Mobile' }} <span class="text-muted">({{ $masked }})</span></label>
                                    </div>
                                @endforeach
                            </div>
                            <button type="submit" class="btn btn-outline-danger btn-sm"><i class="bi bi-send me-1"></i> {{ $otpChannel ? 'Send a new OTP' : 'Send OTP' }}</button>
                        </form>

                        <h6 class="fw-bold text-navy">Step 2 &mdash; Confirm</h6>
                        @if(! $otpChannel)
                            <p class="text-muted small mb-0">Send the code first. You will then enter it here together with the words {{ $phrase }}.</p>
                        @else
                            <form action="{{ route('admin.integrations-system.account-deletion-request.store') }}" method="POST" autocomplete="off">
                                @csrf
                                <div class="mb-3">
                                    <label class="form-label fw-semibold" for="deletion-otp">6-digit code sent to your {{ $otpChannel === 'email' ? 'email' : 'mobile' }} ({{ $channels[$otpChannel] }}) <span class="text-danger">*</span></label>
                                    <input id="deletion-otp" type="text" name="otp" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" class="form-control @error('otp') is-invalid @enderror" autocomplete="one-time-code" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label fw-semibold" for="deletion-reason">Reason <span class="text-muted small">(optional)</span></label>
                                    <textarea id="deletion-reason" name="reason" class="form-control" rows="2" maxlength="500">{{ old('reason') }}</textarea>
                                </div>
                                <div class="mb-4">
                                    <label class="form-label fw-semibold" for="deletion-confirmation">Type "{{ $phrase }}" to Confirm <span class="text-danger">*</span></label>
                                    <input id="deletion-confirmation" type="text" name="confirmation" maxlength="40" class="form-control border-danger @error('confirmation') is-invalid @enderror" placeholder="{{ $phrase }}" required>
                                </div>
                                <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                                    <a href="/admin/dashboard/owner-dashboard" class="btn btn-light">Cancel</a>
                                    <button type="submit" class="btn btn-danger"><i class="bi bi-trash me-1"></i> Schedule Account Deletion</button>
                                </div>
                            </form>
                        @endif
                    @endif
                </div>
            </div>
            <p class="text-muted small mt-3 mb-0"><i class="bi bi-info-circle me-1"></i> Want a copy of your data first? <a href="{{ route('admin.integrations-system.data-exports') }}">Request a data export</a> before you delete your account.</p>
        @endif
    </div>
</div>
@endsection
