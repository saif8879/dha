@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Branch Details" 
    subtitle="Overview of branch configuration, manager, assigned team, and working schedule"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Branches' => '/admin/branches/branch-list', 'Details' => '#']"
/>

<div class="row g-4">
    <div class="col-lg-5">
        <div class="card card-custom p-4">
            <h5 class="fw-bold text-navy mb-3">{{ $branch->name ?? 'Branch Record' }}</h5>
            <p class="text-muted small">Code: <code>{{ $branch->code ?? 'BRN' }}</code></p>
            <div class="border-top pt-3">
                <div class="py-1"><strong class="small text-secondary">Manager:</strong> <span class="small ms-2">{{ $manager ?: 'Not set' }}</span></div>
                <div class="py-1"><strong class="small text-secondary">Address:</strong> <span class="small ms-2">{{ $address ? collect([$address->line1, $address->line2, $address->city_name, $address->state_name, $address->postal_code])->filter()->implode(', ') : 'Not set' }}</span></div>
                <div class="py-1"><strong class="small text-secondary">Email:</strong> <span class="small ms-2">{{ $branch->email ?? 'N/A' }}</span></div>
                <div class="py-1"><strong class="small text-secondary">Phone:</strong> <span class="small ms-2">{{ $branch->phone ?? $branch->mobile ?? 'N/A' }}</span></div>
                <div class="py-1"><strong class="small text-secondary">Status:</strong> <x-status-badge :status="$branch->status ?? 'active'" /></div>
            </div>
        </div>
    </div>

    <div class="col-lg-7">
        <div class="card card-custom p-4">
            <h5 class="fw-bold text-navy mb-3"><i class="bi bi-people text-teal me-2"></i> Assigned Branch Team</h5>
            <x-data-table :headers="['Employee Name', 'Role', 'Status']" :rows="$team">
                @foreach($team as $m)
                    <tr>
                        <td><span class="fw-semibold text-navy">{{ $m->name }}</span></td>
                        <td class="text-capitalize">{{ $m->role ?? 'Employee' }}</td>
                        <td><x-status-badge status="active" /></td>
                    </tr>
                @endforeach
            </x-data-table>
        </div>
    </div>
</div>
@endsection
