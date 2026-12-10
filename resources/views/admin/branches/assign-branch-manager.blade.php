@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Assign Branch Manager: {{ $branch->name ?? 'Branch' }}" 
    subtitle="Designate lead supervisor responsible for branch performance and employee oversight"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Branches' => '/admin/branches/branch-list', 'Assign Manager' => '#']"
>
    <x-slot:actions>
        <a href="/admin/branches/branch-list" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Cancel</a>
    </x-slot:actions>
</x-page-header>

<div class="card card-custom border-0 shadow-sm rounded-3 p-4 max-w-xl">
    <form action="/admin/branches/assign-branch-manager/{{ $branch->id }}" method="POST">
        @csrf
        <div class="mb-3">
            <label class="form-label fw-semibold small text-secondary">Select Branch Manager</label>
            <select name="manager_user_id" class="form-select" required>
                <option value="">-- Choose Employee --</option>
                @foreach($employees as $emp)
                    <option value="{{ $emp->id }}" {{ ($branch->manager_user_id ?? 0) == $emp->id ? 'selected' : '' }}>
                        {{ $emp->name }}{{ !empty($emp->email) ? ' (' . $emp->email . ')' : '' }}
                    </option>
                @endforeach
            </select>
        </div>

        <div class="mt-4">
            <button type="submit" class="btn btn-navy"><i class="bi bi-check-circle me-1"></i> Assign as Manager</button>
            <a href="/admin/branches/branch-list" class="btn btn-outline-secondary ms-2">Cancel</a>
        </div>
    </form>
</div>
@endsection
