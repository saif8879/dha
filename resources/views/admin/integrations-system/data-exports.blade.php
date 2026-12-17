@extends('layouts.admin')

@section('content')
<x-page-header
    title="Download My Data"
    subtitle="Download a ZIP copy of your personal data{{ $ownedBusinesses ? ' and the data of the business you own' : '' }}. Only you can see and download your exports."
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Privacy' => route('admin.integrations-system.privacy-data-controls'), 'Download My Data' => '#']"
>
</x-page-header>

@if($errors->any())
    <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
@endif

<div class="card border-0 shadow-sm rounded-3 mb-4">
    <div class="card-body p-4">
        <h6 class="fw-bold text-navy mb-2"><i class="bi bi-file-earmark-zip me-2"></i>Request a new export</h6>
        <p class="text-muted small mb-3">The export is prepared in the background and stays downloadable for {{ $linkDays }} days.
            You can request up to {{ $dailyLimit }} exports in 24 hours, one at a time.</p>
        <form action="{{ route('admin.integrations-system.data-exports.store') }}" method="POST">
            @csrf
            <input type="hidden" name="request_key" value="{{ $requestKey }}">
            @if($ownedBusinesses)
                <div class="form-check form-switch mb-3">
                    <input type="hidden" name="include_security_log" value="0">
                    <input class="form-check-input" type="checkbox" role="switch" id="include-security-log" name="include_security_log" value="1">
                    <label class="form-check-label" for="include-security-log">Include business security log (staff IP addresses)</label>
                    <div class="form-text">Off by default. Turn it on only if you need the sign-in and activity history of your team.</div>
                </div>
            @endif
            @if($hasActiveExport)
                <button type="submit" class="btn btn-navy" disabled><i class="bi bi-hourglass-split me-1"></i> Request export</button>
                <span class="text-muted small ms-2">An export is already being prepared. You can request another one when it is finished.</span>
            @else
                <button type="submit" class="btn btn-navy"><i class="bi bi-plus-lg me-1"></i> Request export</button>
            @endif
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-download me-2"></i>Your exports</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Contents</th>
                        <th>Status</th>
                        <th>Requested</th>
                        <th>Download until</th>
                        <th class="text-end">Download</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($exports as $export)
                        @php
                            $badge = ['ready' => 'success', 'queued' => 'secondary', 'processing' => 'info', 'failed' => 'danger', 'expired' => 'light text-dark'][$export['status']] ?? 'secondary';
                        @endphp
                        <tr>
                            <td>
                                <span class="fw-semibold text-navy">{{ $export['scope'] === 'personal_and_business' ? 'Personal and business data' : 'Personal data' }}</span>
                                @if($export['include_security_log'])<span class="badge bg-light text-dark ms-1">with security log</span>@endif
                            </td>
                            <td>
                                <span class="badge bg-{{ $badge }}">{{ strtoupper($export['status']) }}</span>
                                @if($export['failure_reason'])<div class="small text-danger mt-1">{{ $export['failure_reason'] }}</div>@endif
                            </td>
                            <td>{{ $export['created_at'] ?? '—' }}</td>
                            <td>{{ $export['expires_at'] ?? '—' }}</td>
                            <td class="text-end">
                                @if($export['downloadable'])
                                    <a class="btn btn-sm btn-navy" href="{{ route('admin.integrations-system.data-exports.download', $export['id']) }}"><i class="bi bi-download me-1"></i> Download</a>
                                @elseif(in_array($export['status'], ['queued', 'processing'], true))
                                    <span class="text-muted small">Being prepared&hellip; refresh this page</span>
                                @else
                                    <span class="text-muted small">Not available</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">You have not requested a data export yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($exports->hasPages())<div class="card-footer">{{ $exports->links() }}</div>@endif
</div>
@endsection
