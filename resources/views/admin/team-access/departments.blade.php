@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Business Departments" 
    subtitle="Organize team members by functional operational units (Sales, Support, Marketing, Tech)"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Team & Access' => '/admin/team-access/employee-list', 'Departments' => '#']"
>
    <x-slot:actions>
        <button class="btn btn-navy btn-sm" data-bs-toggle="modal" data-bs-target="#newDepartmentModal">
            <i class="bi bi-plus-lg me-1"></i> Add Department
        </button>
    </x-slot:actions>
</x-page-header>

<div class="card card-custom border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-diagram-3 me-2 text-emerald"></i>Active Departments</h6>
        <span class="badge bg-light text-muted fw-normal">{{ count($departments) }} Departments</span>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-4">Department Name</th>
                        <th>Code</th>
                        <th>Created At</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($departments as $dept)
                        <tr>
                            <td class="ps-4 fw-semibold text-navy">{{ $dept->name }}</td>
                            <td><span class="badge bg-light text-dark font-monospace">{{ $dept->code ?? 'DEP-'.$dept->id }}</span></td>
                            <td>{{ \App\Support\IndiaTime::show($dept->created_at ?? null, 'N/A') }}</td>
                            <td class="text-end pe-4">
                                <button class="btn btn-sm btn-light border"><i class="bi bi-pencil"></i></button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="text-center py-5 text-muted">
                                <i class="bi bi-diagram-2 fs-1 d-block mb-2 text-secondary"></i>
                                No custom departments configured yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
