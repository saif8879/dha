@extends('layouts.super-admin')
@section('content')
@php($Coupon = \App\Services\Billing\CheckoutCoupons::class)
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="mb-0">Discount Coupons</h2>
        <a href="{{ route('super-admin.plans-revenue.coupon-usage') }}" class="btn btn-outline-secondary">Coupon usage</a>
    </div>
    @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif

    <form method="post" action="{{ route('super-admin.plans-revenue.coupons.store') }}" class="card card-body mb-4">
        @csrf
        <div class="row g-3">
            <div class="col-md-4">
                <label for="scope" class="form-label">Applies to</label>
                <select id="scope" class="form-select" name="scope">
                    @foreach($scopes as $scope => $label)
                        <option value="{{ $scope }}" @selected(old('scope', $Coupon::PACKAGE) === $scope)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            @foreach([
                ['code', 'Code', 'text', 'required maxlength=50'], ['name', 'Name', 'text', 'required maxlength=150'],
                ['discount_value', 'Discount %', 'number', 'required min=0.01 max=100 step=0.01'],
                ['minimum_order', 'Minimum order (INR)', 'number', 'min=0 step=0.01'],
                ['max_discount', 'Maximum discount (INR)', 'number', 'min=0 step=0.01'],
                ['usage_limit', 'Total usage limit', 'number', 'min=1'], ['per_business_limit', 'Per-business limit', 'number', 'min=1'],
                ['starts_at', 'Starts at', 'datetime-local', ''], ['expires_at', 'Expires at', 'datetime-local', ''],
            ] as [$field, $label, $type, $attributes])
                <div class="col-md-4">
                    <label for="{{ $field }}" class="form-label">{{ $label }}</label>
                    <input id="{{ $field }}" class="form-control" name="{{ $field }}" type="{{ $type }}" value="{{ old($field, $field === 'per_business_limit' ? 1 : null) }}" {!! $attributes !!}>
                </div>
            @endforeach
        </div>
        <p class="form-text mb-0">Coupons with an INR minimum or maximum apply to INR payments. The final amount must meet the payment minimum.</p>
        <button class="btn btn-primary mt-3 align-self-start">Create coupon</button>
    </form>

    <div class="card"><div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Code</th><th>Name</th><th>Applies to</th><th>Discount</th><th>Uses</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse($coupons as $coupon)
                    <tr>
                        <td>{{ $coupon->code }}</td><td>{{ $coupon->name }}</td><td>{{ $scopes[$Coupon::scope($coupon)] ?? '—' }}</td>
                        <td>{{ number_format($Coupon::percent($coupon), 2) }}%</td>
                        <td>{{ $coupon->usage_count }} / {{ $coupon->usage_limit ?: '∞' }}</td>
                        <td>{{ $coupon->is_active ? 'Active' : 'Inactive' }}</td>
                        <td><form method="post" action="{{ route('super-admin.plans-revenue.coupons.toggle', $coupon->id) }}">
                            @csrf @method('PATCH')
                            <button class="btn btn-sm {{ $coupon->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}">{{ $coupon->is_active ? 'Deactivate' : 'Activate' }}</button>
                        </form></td>
                    </tr>
                @empty
                    <tr><td colspan="7">No coupons found.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div></div>
</div>
@endsection
