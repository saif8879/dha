@extends('layouts.admin')

@section('content')
    <x-page-header title="Edit Branch: {{ $branch->name ?? 'Branch' }}"
        subtitle="Update branch location details, operational code, and contact information" :breadcrumbs="[
            'Dashboard' => '/admin/dashboard/owner-dashboard',
            'Branches' => '/admin/branches/branch-list',
            'Edit' => '#',
        ]">
        <x-slot:actions>
            <a href="/admin/branches/branch-list" class="btn btn-outline-secondary btn-sm"><i
                    class="bi bi-arrow-left me-1"></i> Cancel</a>
        </x-slot:actions>
    </x-page-header>

    <div class="card card-custom border-0 shadow-sm rounded-3 p-4 max-w-3xl">
        <form action="/admin/branches/edit-branch/{{ $branch->id }}" method="POST">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold small text-secondary">Branch Name</label>
                    <input type="text" name="name" class="form-control" value="{{ $branch->name ?? '' }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small text-secondary">Branch Code</label>
                    <input type="text" name="code" class="form-control" value="{{ $branch->code ?? '' }}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small text-secondary">Branch Email</label>
                    <input type="email" name="email" class="form-control" value="{{ $branch->email ?? '' }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold small text-secondary">Phone / Mobile</label>
                    <input type="text" name="phone" class="form-control" value="{{ $branch->phone ?? $branch->mobile ?? '' }}">
                </div>
            </div>

            <div class="mt-4 pt-3 border-top">
                <button type="submit" class="btn btn-navy"><i class="bi bi-check-lg me-1"></i> Update Branch</button>
                <a href="/admin/branches/branch-list" class="btn btn-outline-secondary ms-2">Cancel</a>
            </div>
        </form>
    </div>
@endsection
