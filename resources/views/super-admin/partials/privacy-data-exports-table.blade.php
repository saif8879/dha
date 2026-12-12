{{-- Read-only list of data exports. $exports comes from PrivacyRequestMonitor (safe columns only, never the file). --}}
@php
    $badges = ['ready' => 'success', 'queued' => 'secondary', 'processing' => 'info', 'failed' => 'danger', 'expired' => 'light text-dark'];
@endphp
<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Export ID</th>
                        <th>Requested by</th>
                        <th>Contents</th>
                        <th>Status</th>
                        <th>Requested</th>
                        <th>Completed</th>
                        <th>Expires</th>
                        <th>Failure reason</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($exports as $export)
                        <tr>
                            <td><span class="badge bg-light text-dark font-monospace">{{ $export['public_id'] ?? '—' }}</span></td>
                            <td>
                                <div class="fw-semibold text-navy">{{ $export['user']['name'] }}</div>
                                @if($export['user']['email'])<div class="small text-muted">{{ $export['user']['email'] }}</div>@endif
                            </td>
                            <td>
                                {{ $export['scope'] === 'personal_and_business' ? 'Personal and business data' : 'Personal data' }}
                                @if($export['business_name'])<div class="small text-muted">{{ $export['business_name'] }}</div>@endif
                                @if($export['include_security_log'])<span class="badge bg-light text-dark">with security log</span>@endif
                            </td>
                            <td><span class="badge bg-{{ $badges[$export['status']] ?? 'secondary' }}">{{ strtoupper((string) $export['status']) }}</span></td>
                            <td>{{ $export['created_at'] ?? '—' }}</td>
                            <td>{{ $export['completed_at'] ?? '—' }}</td>
                            <td>{{ $export['expires_at'] ?? '—' }}</td>
                            <td class="small text-danger">{{ $export['failure_reason'] ?? '' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">No data exports.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($exports->hasPages())<div class="card-footer bg-white">{{ $exports->links() }}</div>@endif
</div>
<p class="text-muted small mt-3 mb-0"><i class="bi bi-info-circle me-1"></i> Read-only. Times are in {{ config('app.timezone') }}. An export can only be downloaded by the person who requested it; it cannot be opened from this panel.</p>
