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
        <form action="/admin/branches/edit-branch/{{ $branch->id }}" method="POST" novalidate>
            @csrf
            @if($errors->any())<div class="alert alert-danger" role="alert">Please correct the marked fields.</div>@endif
            @include('admin.branches._fields')

            <div class="mt-4 pt-3 border-top">
                <button type="submit" class="btn btn-navy"><i class="bi bi-check-lg me-1"></i> Update Branch</button>
                <a href="/admin/branches/branch-list" class="btn btn-outline-secondary ms-2">Cancel</a>
            </div>
        </form>
    </div>
@endsection
