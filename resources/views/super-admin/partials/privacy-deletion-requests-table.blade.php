{{-- Read-only list of account deletion requests. $requests comes from PrivacyRequestMonitor (safe columns only). --}}
@php
    $badges = ['scheduled' => 'warning text-dark', 'processing' => 'info', 'completed' => 'success', 'cancelled' => 'secondary', 'failed' => 'danger'];
@endphp
<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Request ID</th>
                        <th>User</th>
                        <th>Scope</th>
                        <th>Status</th>
                        <th>Requested</th>
                        <th>Scheduled for</th>
                        <th>Completed / Cancelled</th>
                        <th>Failure reason</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($requests as $request)
                        <tr>
                            <td><span class="badge bg-light text-dark font-monospace">{{ $request['public_id'] ?? '—' }}</span></td>
                            <td>
                                <div class="fw-semibold text-navy">{{ $request['user']['name'] }}</div>
                                @if($request['user']['email'])<div class="small text-muted">{{ $request['user']['email'] }}</div>@endif
                            </td>
                            <td>
                                {{ $request['scope'] === 'account_and_businesses' ? 'Account and businesses' : 'Account' }}
                                @if($request['business_name'])<div class="small text-muted">{{ $request['business_name'] }}</div>@endif
                            </td>
                            <td><span class="badge bg-{{ $badges[$request['status']] ?? 'secondary' }}">{{ strtoupper((string) $request['status']) }}</span></td>
                            <td>{{ $request['requested_at'] ?? '—' }}</td>
                            <td>{{ $request['scheduled_deletion_at'] ?? '—' }}</td>
                            <td>
                                @if($request['completed_at'])Completed {{ $request['completed_at'] }}
                                @elseif($request['cancelled_at'])Cancelled {{ $request['cancelled_at'] }}
                                @else — @endif
                            </td>
                            <td class="small text-danger">{{ $request['failure_reason'] ?? '' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">No account deletion requests.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @if($requests->hasPages())<div class="card-footer bg-white">{{ $requests->links() }}</div>@endif
</div>
<p class="text-muted small mt-3 mb-0"><i class="bi bi-info-circle me-1"></i> Read-only. Times are in {{ config('app.timezone') }}. A deletion is only ever started and cancelled by the account holder. Failed requests are run again automatically by the daily job.</p>
