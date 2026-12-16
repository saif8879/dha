@extends('layouts.super-admin')

@section('content')
<h1 class="h4 fw-bold text-navy mb-4">Admin Sessions</h1>
<div class="table-responsive">
    <table class="table align-middle">
        <thead>
            <tr><th scope="col">Device</th><th scope="col">Platform</th><th scope="col">Last active</th><th scope="col">Status</th></tr>
        </thead>
        <tbody>
            @forelse ($sessions as $session)
                <tr>
                    <td>{{ $session->device_name ?: 'Unknown device' }}</td>
                    <td>{{ $session->platform ?: 'Unknown platform' }}</td>
                    <td>{{ $session->last_activity_at ?: 'Unknown' }}</td>
                    <td>
                        @if ($session->revoked_at)
                            Revoked
                        @elseif ($session->expires_at && now()->greaterThanOrEqualTo($session->expires_at))
                            Expired
                        @else
                            Active
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-muted">No sessions recorded.</td></tr>
            @endforelse
        </tbody>
    </table>
</div>
{{ $sessions->links() }}
@endsection
