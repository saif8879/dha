@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Create New Branch" 
    subtitle="Define a new operational branch for location-based lead routing and employee assignments"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Branches' => '/admin/branches/branch-list', 'Create' => '#']"
/>

<div class="card card-custom p-4 max-w-3xl">
    <form action="/admin/branches/create-branch" method="POST" novalidate>
        @csrf
        @if($errors->any())<div class="alert alert-danger" role="alert">Please correct the marked fields.</div>@endif
        @include('admin.branches._fields')
        <div class="mt-4">
            <button type="submit" class="btn btn-navy"><i class="bi bi-building-add me-1"></i> Save Branch</button>
            <a href="/admin/branches/branch-list" class="btn btn-outline-secondary ms-2">Cancel</a>
        </div>
    </form>
</div>
@endsection
