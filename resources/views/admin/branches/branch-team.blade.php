@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Branch Team Members" 
    subtitle="View assigned sales representatives, support staff, and field operators for this branch"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Branches' => '/admin/branches/branch-list', 'Team' => '#']"
>
    <x-slot:actions>
        <a href="/admin/branches/branch-list" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Back</a>
    </x-slot:actions>
</x-page-header>

<div class="card card-custom border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-people-fill me-2 text-emerald"></i>Assigned Branch Staff</h6>
        <span class="badge bg-light text-muted fw-normal">{{ count($team) }} Members</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Staff Name</th>
                        <th>Email</th>
                        <th>Mobile</th>
                        <th>Role</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($team as $member)
                        <tr>
                            <td class="ps-4">
                                <a href="/admin/team-access/employee-details/{{ $member->id }}" class="fw-semibold text-navy text-decoration-none">
                                    {{ $member->name }}
                                </a>
                            </td>
                            <td>{{ $member->email }}</td>
                            <td>{{ $member->mobile ?? 'N/A' }}</td>
                            <td><span class="badge bg-light text-navy">{{ $member->role ?? 'Employee' }}</span></td>
                            <td><span class="badge bg-success-subtle text-success">Active</span></td>
                            <td class="text-end pe-4">
                                <a href="/admin/team-access/employee-details/{{ $member->id }}" class="btn btn-sm btn-outline-navy">
                                    View Details &rarr;
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">
                                <i class="bi bi-people fs-1 d-block mb-2 text-secondary"></i>
                                No team members assigned to this branch yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
