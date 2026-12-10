@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Branch Working Hours" 
    subtitle="Define branch operating schedule, customer visiting slots, and weekly off-days"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Branches' => '/admin/branches/branch-list', 'Hours' => '#']"
>
    <x-slot:actions>
        <a href="/admin/branches/branch-list" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Back</a>
    </x-slot:actions>
</x-page-header>

<div class="card card-custom border-0 shadow-sm rounded-3 p-4 max-w-3xl">
    <div class="table-responsive">
        <table class="table align-middle">
            <thead class="table-light">
                <tr>
                    <th>Day</th>
                    <th>Opening Time</th>
                    <th>Closing Time</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @foreach(['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'] as $day)
                    <tr>
                        <td class="fw-semibold text-navy">{{ $day }}</td>
                        <td><input type="time" class="form-control form-control-sm" value="{{ $day == 'Sunday' ? '' : '09:00' }}" {{ $day == 'Sunday' ? 'disabled' : '' }}></td>
                        <td><input type="time" class="form-control form-control-sm" value="{{ $day == 'Sunday' ? '' : '18:00' }}" {{ $day == 'Sunday' ? 'disabled' : '' }}></td>
                        <td>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" {{ $day != 'Sunday' ? 'checked' : '' }}>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    <div class="mt-3 text-end">
        <button type="button" class="btn btn-navy"><i class="bi bi-check-lg me-1"></i> Save Working Hours</button>
    </div>
</div>
@endsection
