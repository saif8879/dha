{{-- Official WhatsApp Business API (Meta Cloud API) through Meta's Embedded Signup. Needs services.whatsapp_cloud configured. --}}
<div class="row justify-content-center mb-4">
    <div class="col-xl-8 col-lg-9">
        <div class="card border-0 shadow-sm rounded-3" data-cloud-signup>
            <div class="card-body p-4 p-lg-5">
                <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 border-bottom pb-4 mb-4">
                    <div class="d-flex align-items-center gap-2">
                        <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary-subtle text-primary" style="width: 44px; height: 44px;">
                            <i class="bi bi-patch-check-fill fs-4"></i>
                        </span>
                        <div>
                            <h4 class="fw-bold text-navy mb-0">Official WhatsApp Business API <span class="badge bg-success-subtle text-success align-middle ms-1">Recommended</span></h4>
                            <span class="text-muted small">Verified by Meta. No phone to keep online, no ban risk from WhatsApp Web limits.</span>
                        </div>
                    </div>
                    <span id="cloudBadge" class="badge bg-secondary-subtle text-secondary px-3 py-2">Not started</span>
                </div>

                <div id="cloudAlert" class="alert d-none" role="alert"></div>

                <div class="row g-4">
                    <div class="col-md-6">
                        <h6 class="fw-bold text-navy mb-2"><i class="bi bi-check2-circle me-1 text-success"></i> What you need</h6>
                        <ul class="small text-muted ps-3 mb-3">
                            <li>A Facebook account that manages your business (a Meta Business Portfolio is created for you if there is none).</li>
                            <li>A phone number that can receive an SMS or a call for the code. A number already on the WhatsApp app must be removed from it first, or its chats move to the API.</li>
                            <li>For higher sending limits and a green tick: Meta business verification (KYC) with your business documents, such as GST, Udyam or company registration. You can start it after connecting.</li>
                        </ul>
                        <div class="small text-muted">Meta handles the whole sign-up in its own window. Dhanode never sees your Facebook password.</div>
                    </div>
                    <div class="col-md-6">
                        <form id="cloudForm" class="vstack gap-3" onsubmit="return false">
                            @csrf
                            <div><label class="form-label fw-semibold" for="cloudBranch">This number is for</label><select class="form-select" id="cloudBranch" name="branch_id"><option value="">Whole business</option>@foreach($branches as $branch)<option value="{{ $branch->public_id }}" @selected($selectedBranch === $branch->public_id)>{{ $branch->name }}</option>@endforeach</select></div>
                            <div class="form-check form-switch border rounded-3 px-3 py-2 ps-5 bg-primary-subtle border-primary-subtle"><input class="form-check-input" type="checkbox" role="switch" id="cloudMakeDefault" name="make_default" value="1" @checked(! $hasDefault)><label class="form-check-label fw-semibold" for="cloudMakeDefault"><i class="bi bi-star-fill text-primary me-1"></i> Use as the current WhatsApp number</label></div>
                            <button id="cloudButton" type="button" class="btn btn-primary btn-lg" style="background:#1877f2;border-color:#1877f2">
                                <i class="bi bi-facebook me-1"></i> Continue with Facebook
                            </button>
                            <div class="small text-muted text-center">Pop-ups must be allowed for this site.</div>
                        </form>
                    </div>
                </div>

                <div class="border-top mt-4 pt-4">
                    <h6 class="fw-bold text-navy mb-3"><i class="bi bi-info-circle me-1 text-primary"></i> How it works</h6>
                    <div class="row g-3">
                        <div class="col-md-3"><div class="bg-light border rounded-3 p-3 h-100"><span class="badge bg-navy mb-2">1</span><div class="small fw-semibold">Click Continue with Facebook and log in.</div></div></div>
                        <div class="col-md-3"><div class="bg-light border rounded-3 p-3 h-100"><span class="badge bg-navy mb-2">2</span><div class="small fw-semibold">Pick or create your business and WhatsApp Business account.</div></div></div>
                        <div class="col-md-3"><div class="bg-light border rounded-3 p-3 h-100"><span class="badge bg-navy mb-2">3</span><div class="small fw-semibold">Enter the number and the code Meta sends to it.</div></div></div>
                        <div class="col-md-3"><div class="bg-light border rounded-3 p-3 h-100"><span class="badge bg-navy mb-2">4</span><div class="small fw-semibold">Done. Messages start arriving in WhatsApp Chats.</div></div></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
(() => {
    const appId = @json($cloud['app_id']);
    const configId = @json($cloud['config_id']);
    const graphVersion = @json($cloud['graph_version']);
    const completeUrl = @json(route('admin.whatsapp.cloud.complete'));
    const form = document.getElementById('cloudForm');
    const button = document.getElementById('cloudButton');
    const badge = document.getElementById('cloudBadge');
    const alertBox = document.getElementById('cloudAlert');
    const csrf = form.querySelector('input[name="_token"]').value;
    let signup = null; // {waba_id, phone_number_id} from Meta's window
    let code = null;   // one-time code from FB.login
    let sdkReady = false;

    const setAlert = (message, type = 'danger') => { alertBox.className = `alert alert-${type}`; alertBox.textContent = message; };
    const setBadge = (text, type = 'secondary') => { badge.className = `badge bg-${type}-subtle text-${type} px-3 py-2`; badge.textContent = text; };
    const idle = () => { button.disabled = false; button.innerHTML = '<i class="bi bi-facebook me-1"></i> Continue with Facebook'; };

    window.fbAsyncInit = function () {
        FB.init({ appId, autoLogAppEvents: true, xfbml: false, version: graphVersion });
        sdkReady = true;
    };
    const sdk = document.createElement('script');
    sdk.src = 'https://connect.facebook.net/en_US/sdk.js';
    sdk.async = true; sdk.defer = true; sdk.crossOrigin = 'anonymous';
    sdk.onerror = () => { setBadge('Not available', 'danger'); setAlert('The Facebook sign-up window could not be loaded. Check your internet connection or an ad blocker and reload this page.'); };
    document.head.appendChild(sdk);

    // Meta's window reports which business account and number were chosen.
    window.addEventListener('message', (event) => {
        if (!/^https:\/\/([a-z0-9-]+\.)*facebook\.com$/.test(event.origin)) return;
        let data;
        try { data = JSON.parse(event.data); } catch (e) { return; }
        if (!data || data.type !== 'WA_EMBEDDED_SIGNUP') return;
        if (data.event === 'FINISH' || data.event === 'FINISH_ONLY_WABA' || data.event === 'FINISH_WHATSAPP_BUSINESS_APP_ONBOARDING') {
            signup = { waba_id: data.data?.waba_id, phone_number_id: data.data?.phone_number_id };
            complete();
        } else if (data.event === 'CANCEL') {
            setBadge('Cancelled', 'warning');
            setAlert(data.data?.current_step ? `Sign-up was closed at step "${data.data.current_step}". Nothing was connected.` : 'Sign-up was closed. Nothing was connected.', 'warning');
            idle();
        } else if (data.event === 'ERROR') {
            setBadge('Failed', 'danger');
            setAlert(data.data?.error_message || 'Meta reported an error during sign-up.');
            idle();
        }
    });

    let completing = false;
    const complete = async () => {
        if (completing || !code || !signup?.phone_number_id || !signup?.waba_id) return;
        completing = true;
        setBadge('Connecting', 'warning');
        button.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Connecting';
        try {
            const body = new FormData(form);
            body.set('code', code); body.set('waba_id', signup.waba_id); body.set('phone_number_id', signup.phone_number_id);
            const response = await fetch(completeUrl, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }, body });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok || !payload.success) {
                throw new Error(payload?.message || payload?.error?.message || 'WhatsApp could not be connected.');
            }
            setBadge('Connected', 'success');
            setAlert(`${payload.data.display_phone_number} is connected through the official WhatsApp Business API.`, 'success');
            window.setTimeout(() => window.location.href = payload.data.redirect_url, 1200);
        } catch (error) {
            setBadge('Failed', 'danger');
            setAlert(error.message);
            code = null; signup = null; completing = false;
            idle();
        }
    };

    button.addEventListener('click', () => {
        alertBox.className = 'alert d-none';
        if (!sdkReady || typeof FB === 'undefined') { setAlert('The Facebook window is still loading. Please try again in a moment.', 'warning'); return; }
        if (!configId) { setAlert('The official WhatsApp Business API is not set up yet. Please contact Dhanode support.'); return; }
        button.disabled = true;
        setBadge('Waiting for Meta', 'warning');
        FB.login((response) => {
            if (response?.authResponse?.code) {
                code = response.authResponse.code;
                complete();
            } else {
                setBadge('Cancelled', 'warning');
                setAlert('Facebook login was cancelled. Nothing was connected.', 'warning');
                idle();
            }
        }, {
            config_id: configId, response_type: 'code', override_default_response_type: true,
            extras: { setup: {}, featureType: '', sessionInfoVersion: '3' },
        });
    });
})();
</script>
