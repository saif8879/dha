@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Create New Branch" 
    subtitle="Define a new operational branch for location-based lead routing and employee assignments"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Branches' => '/admin/branches/branch-list', 'Create' => '#']"
/>

<div class="card card-custom p-4 max-w-3xl">
    <form action="/admin/branches/create-branch" method="POST">
        @csrf
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label fw-semibold small text-secondary">Branch Name</label>
                <input type="text" name="name" class="form-control" placeholder="Mumbai Central Branch" required autofocus>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold small text-secondary">Branch Code</label>
                <input type="text" class="form-control" value="Generated automatically (DN001)" disabled>
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold small text-secondary">Branch Email</label>
                <input type="email" name="email" class="form-control" placeholder="mumbai@company.com">
            </div>
            <div class="col-md-6">
                <label class="form-label fw-semibold small text-secondary">Mobile / Phone</label>
                <input type="text" name="phone" class="form-control" inputmode="numeric" maxlength="10" placeholder="9876543210">
            </div>
        </div>
        <div class="mt-4">
            <button type="submit" class="btn btn-navy"><i class="bi bi-building-add me-1"></i> Save Branch</button>
            <a href="/admin/branches/branch-list" class="btn btn-outline-secondary ms-2">Cancel</a>
        </div>
    </form>
</div>
@endsection
