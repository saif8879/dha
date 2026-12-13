@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Employee Invitation Status" 
    subtitle="Track pending, accepted, and expired employee workspace invitations"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Team & Access' => '/admin/team-access/employee-list', 'Invitations' => '#']"
>
    <x-slot:actions>
        <a href="/admin/team-access/invite-employee" class="btn btn-navy btn-sm"><i class="bi bi-person-plus me-1"></i> Invite Employee</a>
    </x-slot:actions>
</x-page-header>

<div class="card card-custom border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-envelope-check me-2 text-emerald"></i>Dispatched Workspace Invitations</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Invited Email</th>
                        <th>Assigned Role</th>
                        <th>Status</th>
                        <th>Sent On</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($invitations ?? [] as $inv)
                        <tr>
                            <td class="ps-4 fw-semibold text-navy">{{ $inv->email }}</td>
                            <td><span class="badge bg-light text-dark text-capitalize">{{ $inv->role }}</span></td>
                            <td><x-status-badge :status="$inv->status" /></td>
                            <td>{{ \App\Support\IndiaTime::show($inv->created_at) }}</td>
                            <td class="text-end pe-4">
                                <button class="btn btn-sm btn-outline-navy">Resend</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted">
                                <i class="bi bi-envelope-slash fs-1 d-block mb-2 text-secondary"></i>
                                No pending employee invitations.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
