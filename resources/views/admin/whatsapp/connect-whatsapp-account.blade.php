@extends('layouts.admin')

@section('content')
<x-page-header
    title="Add WhatsApp Number"
    :subtitle="$ready ? 'Scan a QR code with your phone to link a WhatsApp number' : 'Linking a WhatsApp number by QR code is coming soon'"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'WhatsApp Numbers' => '/admin/whatsapp/whatsapp-accounts', 'Add' => '#']"
>
    <x-slot:actions>
        <a href="/admin/whatsapp/whatsapp-accounts" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Back to numbers</a>
    </x-slot:actions>
</x-page-header>

{{-- The official WhatsApp Business API is a separate option with its own page (KYC first). --}}
<div class="row justify-content-center mb-3">
    <div class="col-xl-8 col-lg-9">
        <a href="{{ route('admin.whatsapp.official') }}" class="card border-0 shadow-sm rounded-3 text-decoration-none" data-official-whatsapp-link>
            <div class="card-body d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 py-3">
                <div class="d-flex align-items-center gap-3">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary-subtle text-primary flex-shrink-0" style="width: 44px; height: 44px;"><i class="bi bi-patch-check-fill fs-4"></i></span>
                    <div><div class="fw-bold text-navy">Want Official WhatsApp instead? <span class="badge bg-success-subtle text-success align-middle ms-1">Recommended</span></div>
                        <div class="small text-muted">The official WhatsApp Business API: verified by Meta, no phone to keep online, no ban risk. Submit your business documents once, then connect.</div></div>
                </div>
                <span class="btn btn-outline-primary btn-sm text-nowrap">Open Official WhatsApp <i class="bi bi-arrow-right ms-1"></i></span>
            </div>
        </a>
    </div>
</div>
@if(! $ready)
{{-- The same words as the WhatsApp card on "Connect an App", so both pages agree. --}}
<div class="row justify-content-center">
    <div class="col-xl-6 col-lg-8">
        <div class="card card-custom text-center p-4 bg-light" data-whatsapp-not-ready>
            <i class="bi bi-whatsapp text-success display-4 mb-2 opacity-50" aria-hidden="true"></i>
            <h2 class="h5 fw-bold text-navy">WhatsApp</h2>
            <p class="text-muted small mb-3">Receive and answer customer messages.</p>
            <div><span class="badge bg-white text-dark border">Coming soon</span></div>
            <p class="small text-muted mt-2 mb-0">We are still setting this up. It is not ready to connect yet.</p>
        </div>
    </div>
</div>
@else
<div class="row justify-content-center">
    <div class="col-xl-8 col-lg-9">
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body p-4 p-lg-5">
                <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 border-bottom pb-4 mb-4">
                    <div>
                        <div class="d-flex align-items-center gap-2 mb-2">
                            <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-success-subtle text-success" style="width: 44px; height: 44px;">
                                <i class="bi bi-whatsapp fs-4"></i>
                            </span>
                            <div>
                                <h4 class="fw-bold text-navy mb-0">Link with a QR code</h4>
                                <span class="text-muted small">Works like WhatsApp Web on your phone</span>
                            </div>
                        </div>
                    </div>
                    <span id="connectionBadge" class="badge bg-secondary-subtle text-secondary px-3 py-2">Not started</span>
                </div>

                <div class="alert alert-warning small mb-4" role="note">
                    <div class="fw-semibold mb-1"><i class="bi bi-exclamation-triangle me-1"></i> Before you link a number</div>
                    <ul class="mb-0 ps-3">
                        <li>This links the WhatsApp on your phone, like WhatsApp Web. It is not the official WhatsApp Business API, so WhatsApp's own limits apply.</li>
                        <li>Do not send bulk or spam messages. Only message people who know your business or asked to hear from you.</li>
                        <li>A new number must warm up: send only a few messages a day in the first weeks, then slowly send more.</li>
                        <li>If many people block or report the number, WhatsApp can ban it. Dhanode cannot undo a ban.</li>
                    </ul>
                </div>

                <div id="alertBox" class="alert d-none" role="alert"></div>

                <div class="row g-4 align-items-center">
                    <div class="col-md-6">
                        <div class="border rounded-3 bg-light d-flex align-items-center justify-content-center p-4" style="min-height: 340px;">
                            <div id="qrEmpty" class="text-center text-muted">
                                <i class="bi bi-qr-code display-4 d-block mb-3"></i>
                                <div class="fw-semibold">QR waiting</div>
                            </div>
                            <img id="qrImage" src="" alt="WhatsApp QR code" class="img-fluid rounded-3 d-none" style="max-width: 280px;">
                            <code id="qrText" class="d-none text-break small"></code>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <form id="qrForm" class="vstack gap-3">
                            @csrf
                            <div><label class="form-label fw-semibold">This number is for</label><select class="form-select" name="branch_id"><option value="">Whole business</option>@foreach($branches as $branch)<option value="{{ $branch->public_id }}" @selected($selectedBranch === $branch->public_id)>{{ $branch->name }}</option>@endforeach</select><div class="form-text">Choose a branch only when this number belongs to that branch.</div></div>
                            <div class="form-check form-switch border rounded-3 px-3 py-2 ps-5 bg-primary-subtle border-primary-subtle"><input class="form-check-input" type="checkbox" role="switch" id="makeDefault" name="make_default" value="1" @checked(! $hasDefault)><label class="form-check-label fw-semibold" for="makeDefault"><i class="bi bi-star-fill text-primary me-1"></i> Use as the current WhatsApp number</label><div class="form-text mt-0">The current number is shown first in WhatsApp Chats and Numbers.{{ $hasDefault ? ' Switch this on to replace the current number.' : '' }}</div></div>
                            <div class="bg-light border rounded-3 p-3">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="fw-semibold text-navy">QR code time left</span>
                                    <span id="timer" class="small text-muted">60s</span>
                                </div>
                                <div class="progress" style="height: 8px;">
                                    <div id="progressBar" class="progress-bar bg-success" style="width: 0%"></div>
                                </div>
                            </div>

                            <div class="d-grid gap-2">
                                <button id="startButton" type="submit" class="btn btn-emerald">
                                    <i class="bi bi-qr-code-scan me-1"></i> Generate QR Code
                                </button>
                                <button id="checkButton" type="button" class="btn btn-outline-navy" disabled>
                                    <i class="bi bi-arrow-repeat me-1"></i> Check Connection
                                </button>
                                <button id="refreshButton" type="button" class="btn btn-outline-secondary" disabled>
                                    <i class="bi bi-arrow-clockwise me-1"></i> Refresh QR
                                </button>
                                <a href="/admin/whatsapp/whatsapp-accounts" class="btn btn-light">
                                    <i class="bi bi-list-ul me-1"></i> View numbers
                                </a>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="border-top mt-4 pt-4">
                    <h6 class="fw-bold text-navy mb-3"><i class="bi bi-info-circle me-1 text-success"></i> How to connect</h6>
                    <div class="row g-3">
                        <div class="col-md-3">
                            <div class="bg-light border rounded-3 p-3 h-100">
                                <span class="badge bg-navy mb-2">1</span>
                                <div class="small fw-semibold">Click Generate QR Code.</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="bg-light border rounded-3 p-3 h-100">
                                <span class="badge bg-navy mb-2">2</span>
                                <div class="small fw-semibold">Open WhatsApp on your phone.</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="bg-light border rounded-3 p-3 h-100">
                                <span class="badge bg-navy mb-2">3</span>
                                <div class="small fw-semibold">Go to Linked devices and scan.</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="bg-light border rounded-3 p-3 h-100">
                                <span class="badge bg-navy mb-2">4</span>
                                <div class="small fw-semibold">Connection status updates automatically.</div>
                            </div>
                        </div>
                    </div>
                    <div class="alert alert-warning mt-3 mb-0 small">
                        <i class="bi bi-shield-exclamation me-1"></i>
                        Keep this page open while scanning. If the QR expires, use Refresh QR.
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(() => {
    const form = document.getElementById('qrForm');
    const startButton = document.getElementById('startButton');
    const checkButton = document.getElementById('checkButton');
    const refreshButton = document.getElementById('refreshButton');
    const qrImage = document.getElementById('qrImage');
    const qrText = document.getElementById('qrText');
    const qrEmpty = document.getElementById('qrEmpty');
    const badge = document.getElementById('connectionBadge');
    const alertBox = document.getElementById('alertBox');
    const progressBar = document.getElementById('progressBar');
    const timer = document.getElementById('timer');
    const csrf = document.querySelector('input[name="_token"]').value;
    let pollId = null;
    let countdownId = null;
    let statusUrl = null;
    let currentQrCode = null;

    const setAlert = (message, type = 'danger') => {
        alertBox.className = `alert alert-${type}`;
        alertBox.textContent = message;
    };

    const clearAlert = () => {
        alertBox.className = 'alert d-none';
        alertBox.textContent = '';
    };

    const setBadge = (text, type = 'secondary') => {
        badge.className = `badge bg-${type}-subtle text-${type} px-3 py-2`;
        badge.textContent = text;
    };

    const parseResponse = async (response) => {
        const contentType = response.headers.get('content-type') || '';
        if (contentType.includes('application/json')) {
            return response.json();
        }

        const text = await response.text();
        return {
            success: false,
            message: text ? text.slice(0, 220) : 'Server returned an empty response',
        };
    };

    const responseMessage = (payload, fallback) => {
        return payload?.message || payload?.error?.message || payload?.error?.code || fallback;
    };

    const startCountdown = () => {
        let remaining = 60;
        clearInterval(countdownId);
        countdownId = setInterval(() => {
            remaining = Math.max(0, remaining - 1);
            timer.textContent = `${remaining}s`;
            progressBar.style.width = `${((60 - remaining) / 60) * 100}%`;
            if (remaining === 0) clearInterval(countdownId);
        }, 1000);
    };

    const pollStatus = async () => {
        if (!statusUrl) return;
        const statusResponse = await fetch(statusUrl, {headers: {'Accept': 'application/json'}});
        const statusPayload = await parseResponse(statusResponse);
        if (!statusResponse.ok || !statusPayload.success) {
            setBadge('Not available', 'danger');
            setAlert(responseMessage(statusPayload, 'Unable to check WhatsApp connection.'));
            return;
        }

        if (statusPayload.data?.status === 'connected') {
            clearInterval(pollId);
            clearInterval(countdownId);
            setBadge('Connected', 'success');
            setAlert('WhatsApp connected successfully.', 'success');
            window.setTimeout(() => window.location.href = statusPayload.data.redirect_url, 900);
            return;
        }

        if (statusPayload.data?.qr_code && statusPayload.data.qr_code !== currentQrCode) {
            currentQrCode = statusPayload.data.qr_code;
            qrEmpty.classList.add('d-none');
            if (statusPayload.data.qr_code_image) {
                qrImage.src = statusPayload.data.qr_code_image;
                qrImage.classList.remove('d-none');
                qrText.classList.add('d-none');
            } else {
                qrText.textContent = statusPayload.data.qr_code;
                qrText.classList.remove('d-none');
                qrImage.classList.add('d-none');
            }
            startCountdown();
        }

        setBadge('Waiting for scan', 'warning');
    };

    const generateQr = async () => {
        clearAlert();
        clearInterval(pollId);
        startButton.disabled = true;
        startButton.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Generating';
        setBadge('Generating', 'warning');

        try {
            const response = await fetch('{{ route('admin.whatsapp.qr-session') }}', {
                method: 'POST',
                headers: {'X-CSRF-TOKEN': csrf, 'Accept': 'application/json'},
                body: new FormData(form),
            });
            const payload = await parseResponse(response);
            if (!response.ok || !payload.success) {
                throw new Error(responseMessage(payload, 'Unable to generate QR code'));
            }

            qrEmpty.classList.add('d-none');
            currentQrCode = payload.data.qr_code || null;
            if (payload.data.qr_code_image) {
                qrImage.src = payload.data.qr_code_image;
                qrImage.classList.remove('d-none');
                qrText.classList.add('d-none');
            } else {
                qrText.textContent = payload.data.qr_code || '';
                qrText.classList.remove('d-none');
                qrImage.classList.add('d-none');
            }
            setBadge('Waiting for scan', 'warning');
            checkButton.disabled = false;
            refreshButton.disabled = false;
            startButton.disabled = false;
            startButton.innerHTML = '<i class="bi bi-arrow-clockwise me-1"></i> Generate New QR';
            startCountdown();

            statusUrl = '{{ route('admin.whatsapp.qr-session.status', ['instance' => '__INSTANCE__']) }}'
                .replace('__INSTANCE__', encodeURIComponent(payload.data.instance_name));
            pollId = setInterval(pollStatus, 3000);
        } catch (error) {
            setBadge('Failed', 'danger');
            setAlert(error.message);
            startButton.disabled = false;
            startButton.innerHTML = '<i class="bi bi-qr-code-scan me-1"></i> Generate QR Code';
        }
    };

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        generateQr();
    });

    checkButton.addEventListener('click', pollStatus);
    refreshButton.addEventListener('click', generateQr);
})();
</script>
@endif
@endsection
