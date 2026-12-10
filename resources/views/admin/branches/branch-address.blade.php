@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Branch Physical Address" 
    subtitle="Configure geographic coordinates, mailing address, and regional jurisdiction"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Branches' => '/admin/branches/branch-list', 'Address' => '#']"
>
    <x-slot:actions>
        <a href="/admin/branches/branch-list" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Back</a>
    </x-slot:actions>
</x-page-header>

<div class="card card-custom border-0 shadow-sm rounded-3 p-4 max-w-3xl">
    <form action="#" method="POST">
        @csrf
        <div class="row g-3">
            <div class="col-12">
                <label class="form-label fw-semibold small text-secondary">Address Line 1</label>
                <input type="text" name="line1" class="form-control" value="{{ $address->line1 ?? '' }}" placeholder="Plot No, Building, Street">
            </div>
            <div class="col-12">
                <label class="form-label fw-semibold small text-secondary">Address Line 2</label>
                <input type="text" name="line2" class="form-control" value="{{ $address->line2 ?? '' }}" placeholder="Area, Landmark">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold small text-secondary">City</label>
                <input type="text" name="city_name" class="form-control" value="{{ $address->city_name ?? '' }}">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold small text-secondary">State</label>
                <input type="text" name="state_name" class="form-control" value="{{ $address->state_name ?? '' }}">
            </div>
            <div class="col-md-4">
                <label class="form-label fw-semibold small text-secondary">Postal Code</label>
                <input type="text" name="postal_code" class="form-control" value="{{ $address->postal_code ?? '' }}">
            </div>
        </div>

        <div class="mt-4 pt-3 border-top">
            <button type="submit" class="btn btn-navy"><i class="bi bi-check-lg me-1"></i> Save Address</button>
            <a href="/admin/branches/branch-list" class="btn btn-outline-secondary ms-2">Cancel</a>
        </div>
    </form>
</div>
@endsection
