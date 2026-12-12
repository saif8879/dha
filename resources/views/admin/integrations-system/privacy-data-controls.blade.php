@extends('layouts.admin')

@section('content')
<x-page-header
    title="Privacy & Your Data"
    subtitle="Get a copy of your data or ask for your account to be deleted"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Security' => '#', 'Privacy Controls' => '#']"
>
</x-page-header>

<div class="row g-4">
    <div class="col-md-6">
        <div class="card border-0 shadow-sm rounded-3 h-100">
            <div class="card-body p-4 d-flex flex-column">
                <h6 class="fw-bold text-navy mb-2"><i class="bi bi-file-earmark-zip me-2"></i>Export my data</h6>
                <p class="text-muted small flex-grow-1">Request a ZIP file with your personal data. Business owners also get the data of the business they own. The file stays downloadable for {{ max(1, (int) config('privacy.export_link_days', 7)) }} days and only you can download it.</p>
                <div><a href="{{ route('admin.integrations-system.data-exports') }}" class="btn btn-navy"><i class="bi bi-download me-1"></i> Open data exports</a></div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card border-0 shadow-sm rounded-3 h-100">
            <div class="card-body p-4 d-flex flex-column">
                <h6 class="fw-bold text-danger mb-2"><i class="bi bi-trash me-2"></i>Delete my account</h6>
                <p class="text-muted small flex-grow-1">Ask for your account to be permanently deleted. You confirm with a one-time code, nothing is erased for {{ max(1, (int) config('privacy.deletion_grace_days', 30)) }} days, and you can cancel during that time. If you own a business, the business is deleted with your account.</p>
                <div><a href="{{ route('admin.integrations-system.account-deletion-request') }}" class="btn btn-outline-danger"><i class="bi bi-exclamation-triangle me-1"></i> Open account deletion</a></div>
            </div>
        </div>
    </div>
</div>
@endsection
