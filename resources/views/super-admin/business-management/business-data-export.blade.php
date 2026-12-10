@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Business Data Exports</h4>
        <p class="text-muted small mb-0">Data exports that contain {{ $business->name }}@if($business->deleted_at) (deleted business)@endif</p>
    </div>
</div>

@include('super-admin.partials.privacy-data-exports-table')
@endsection
