@extends('layouts.admin')

@section('content')
@php($status = $kyc?->status)
<x-page-header
    title="Official WhatsApp"
    subtitle="The official WhatsApp Business API from Meta: verified business, no phone to keep online, no ban risk from WhatsApp Web limits."
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'WhatsApp Numbers' => '/admin/whatsapp/whatsapp-accounts', 'Official WhatsApp' => '#']"
>
    <x-slot:actions>
        <a href="/admin/whatsapp/whatsapp-accounts" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Back to numbers</a>
    </x-slot:actions>
</x-page-header>

@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if(session('error'))<div class="alert alert-danger">{{ session('error') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><div class="fw-semibold mb-1">Please check the form:</div><ul class="mb-0 ps-3">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif

{{-- The three steps, so the business always knows where it stands. --}}
<div class="row justify-content-center mb-4">
    <div class="col-xl-8 col-lg-9">
        <div class="card card-custom p-3" data-official-steps>
            <div class="row g-3 text-center">
                @php($steps = [['1', 'Send your documents', 'Business proof and ID, checked by Dhanode.', $status !== null], ['2', 'Dhanode approves', 'Usually within 1 to 2 working days.', $approved], ['3', 'Connect with Facebook', 'Meta links your number in a few minutes.', $accounts->where('connection_status', 'connected')->isNotEmpty()]])
                @foreach($steps as [$number, $label, $help, $done])
                <div class="col-md-4"><div class="rounded-3 p-3 h-100 {{ $done ? 'bg-success-subtle' : 'bg-light border' }}"><span class="badge {{ $done ? 'bg-success' : 'bg-navy' }} mb-2">{{ $done ? '✓' : $number }}</span><div class="fw-semibold small">{{ $label }}</div><div class="small text-muted">{{ $help }}</div></div></div>
                @endforeach
            </div>
        </div>
    </div>
</div>

@if($status === 'pending')
<div class="row justify-content-center">
    <div class="col-xl-8 col-lg-9">
        <div class="card border-0 shadow-sm rounded-3" data-kyc-pending>
            <div class="card-body p-4 p-lg-5">
                <div class="d-flex align-items-center gap-3 mb-3">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-warning-subtle text-warning-emphasis" style="width: 44px; height: 44px;"><i class="bi bi-hourglass-split fs-4"></i></span>
                    <div><h4 class="fw-bold text-navy mb-0">Your documents are being checked</h4><span class="text-muted small">Sent {{ $kyc->submitted_at?->diffForHumans() }} for {{ $kyc->legal_name }}</span></div>
                </div>
                <p class="text-muted mb-3">Our team usually finishes within 1 to 2 working days. You will see the result here and get a notification. Nothing else is needed from you right now.</p>
                <div class="small"><span class="fw-semibold">Documents sent:</span>
                    @foreach($kyc->documents as $index => $document)<a class="ms-2 text-decoration-none" href="{{ route('admin.whatsapp.official.document', [$kyc->public_id, $index]) }}"><i class="bi bi-paperclip"></i> {{ $document['name'] }}</a>@endforeach
                </div>
            </div>
        </div>
    </div>
</div>
@elseif($approved)
<div class="row justify-content-center mb-4">
    <div class="col-xl-8 col-lg-9">
        <div class="alert alert-success d-flex align-items-center gap-2 mb-0" data-kyc-approved><i class="bi bi-patch-check-fill fs-5"></i><div><b>KYC approved</b> for {{ $kyc->legal_name }} on {{ $kyc->reviewed_at?->format('d M Y') }}. You can connect your official WhatsApp number now.</div></div>
    </div>
</div>
@if($cloud['ready'])
@include('admin.whatsapp._cloud-signup')
@else
<div class="row justify-content-center">
    <div class="col-xl-8 col-lg-9">
        <div class="card card-custom p-4 text-center" data-cloud-not-ready>
            <i class="bi bi-tools text-primary display-5 mb-2" aria-hidden="true"></i>
            <h5 class="fw-bold text-navy">Dhanode is finishing the Meta setup</h5>
            <p class="text-muted small mb-0">Your KYC is approved. The Connect with Facebook button appears here as soon as our Meta app is live. Our team will let you know.</p>
        </div>
    </div>
</div>
@endif
@else
<div class="row justify-content-center">
    <div class="col-xl-8 col-lg-9">
        <div class="card border-0 shadow-sm rounded-3" data-kyc-form>
            <div class="card-body p-4 p-lg-5">
                @if($status === 'rejected')
                <div class="alert alert-danger" data-kyc-rejected><div class="fw-semibold"><i class="bi bi-x-circle me-1"></i> Our team could not approve the last documents</div><div class="small mt-1">{{ $kyc->review_note ?: 'Please check the documents and send them again.' }}</div><div class="small text-muted mt-1">Checked on {{ $kyc->reviewed_at?->format('d M Y') }}. Fix what is mentioned and send the form again.</div></div>
                @endif
                <div class="d-flex align-items-center gap-3 mb-3">
                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary-subtle text-primary" style="width: 44px; height: 44px;"><i class="bi bi-file-earmark-check fs-4"></i></span>
                    <div><h4 class="fw-bold text-navy mb-0">Send your business documents (KYC)</h4><span class="text-muted small">Meta allows the official API only for real, registered businesses. Dhanode checks this before connecting you.</span></div>
                </div>
                <div class="alert alert-light border small mb-4">
                    <div class="fw-semibold mb-1">What you need</div>
                    <ul class="mb-0 ps-3">
                        <li>Business registration proof: GST certificate, Udyam, shop and establishment licence, or certificate of incorporation.</li>
                        <li>ID proof of the owner or a director: Aadhaar, PAN or passport.</li>
                        <li>Optional: address proof such as an electricity bill, bank statement or rent agreement.</li>
                        <li>PDF, JPG or PNG, up to 8 MB each. Your files are stored privately and used only for this check.</li>
                    </ul>
                </div>
                <form method="POST" action="{{ route('admin.whatsapp.official.kyc') }}" enctype="multipart/form-data" class="vstack gap-3">
                    @csrf
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label fw-semibold" for="legalName">Registered business name</label><input class="form-control" id="legalName" name="legal_name" value="{{ old('legal_name', $kyc->legal_name ?? $business->name) }}" required maxlength="190"></div>
                        <div class="col-md-6"><label class="form-label fw-semibold" for="businessType">Business type</label><select class="form-select" id="businessType" name="business_type">@foreach(['Sole proprietorship', 'Partnership', 'Private limited company', 'LLP', 'Trust or society', 'Other'] as $type)<option @selected(old('business_type', $kyc->business_type ?? '') === $type)>{{ $type }}</option>@endforeach</select></div>
                        <div class="col-md-6"><label class="form-label fw-semibold" for="registrationNumber">GST, Udyam or CIN number</label><input class="form-control" id="registrationNumber" name="registration_number" value="{{ old('registration_number', $kyc->registration_number ?? '') }}" maxlength="80" placeholder="Optional but speeds up the check"></div>
                        <div class="col-md-6"><label class="form-label fw-semibold" for="website">Website or social page</label><input class="form-control" id="website" name="website" value="{{ old('website', $kyc->website ?? '') }}" maxlength="255" placeholder="Optional"></div>
                        <div class="col-md-6"><label class="form-label fw-semibold" for="contactName">Contact person</label><input class="form-control" id="contactName" name="contact_name" value="{{ old('contact_name', $kyc->contact_name ?? auth()->user()->name) }}" required maxlength="190"></div>
                        <div class="col-md-6"><label class="form-label fw-semibold" for="contactPhone">Contact phone</label><input class="form-control" id="contactPhone" name="contact_phone" value="{{ old('contact_phone', $kyc->contact_phone ?? $business->phone) }}" required maxlength="30" placeholder="+91 98765 43210"></div>
                        <div class="col-12"><label class="form-label fw-semibold" for="address">Business address</label><textarea class="form-control" id="address" name="address" rows="2" maxlength="1000">{{ old('address', $kyc->address ?? '') }}</textarea></div>
                    </div>
                    <div class="border rounded-3 p-3 bg-light">
                        <div class="fw-semibold mb-2"><i class="bi bi-paperclip me-1"></i> Documents</div>
                        @foreach($documentTypes as $type => $label)
                        <div class="mb-2"><label class="form-label small mb-1" for="document_{{ $type }}">{{ $label }} {{ $type === 'address' ? '(optional)' : '' }}</label><input class="form-control form-control-sm" type="file" id="document_{{ $type }}" name="document_{{ $type }}" accept=".pdf,.jpg,.jpeg,.png" @required($type !== 'address')></div>
                        @endforeach
                    </div>
                    <div><label class="form-label fw-semibold" for="notes">Anything our team should know</label><textarea class="form-control" id="notes" name="notes" rows="2" maxlength="2000" placeholder="Optional">{{ old('notes') }}</textarea></div>
                    <div class="form-check"><input class="form-check-input" type="checkbox" id="consent" name="consent" value="1" required><label class="form-check-label small" for="consent">I confirm these documents belong to this business and I am allowed to share them for verification.</label></div>
                    <div class="d-grid d-md-flex gap-2"><button class="btn btn-primary btn-lg"><i class="bi bi-send me-1"></i> Send for verification</button><a href="{{ route('admin.whatsapp.connect-whatsapp-account') }}" class="btn btn-light">Use QR code instead</a></div>
                </form>
            </div>
        </div>
    </div>
</div>
@endif

@if($accounts->isNotEmpty())
<div class="row justify-content-center mt-4">
    <div class="col-xl-8 col-lg-9">
        <div class="card card-custom p-3" data-official-numbers>
            <div class="d-flex justify-content-between align-items-center mb-2"><h6 class="fw-bold text-navy mb-0">Your official WhatsApp numbers</h6><a class="small text-decoration-none" href="{{ route('admin.whatsapp.whatsapp-accounts') }}">Manage on WhatsApp Numbers</a></div>
            <div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead><tr><th>Number</th><th>Name at Meta</th><th>Status</th><th>Meta verification</th></tr></thead><tbody>
            @foreach($accounts as $acc)
            <tr><td><b>{{ $acc->display_phone_number }}</b>@if($acc->is_default) <span class="badge bg-primary-subtle text-primary ms-1">Current</span>@endif</td><td>{{ $acc->business_account_name }}</td><td><x-status-badge :status="$acc->connection_status" /></td><td class="small text-muted">{{ str_replace('_', ' ', ucfirst((string) (data_get($acc->settings, 'business_verification_status') ?: 'not verified yet'))) }}</td></tr>
            @endforeach
            </tbody></table></div>
        </div>
    </div>
</div>
@endif
@endsection
