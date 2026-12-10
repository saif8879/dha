@extends('layouts.admin')
@section('content')
<x-page-header title="Available Coupons" subtitle="Currently active commercial offers" :breadcrumbs="['Dashboard'=>'/admin/dashboard/owner-dashboard','Billing'=>'#','Coupons'=>'#']"/>
<div class="row g-3">@forelse($coupons as $c)<div class="col-md-6"><div class="card border-0 shadow-sm"><div class="card-body"><h5>{{ $c->code }}</h5><p>{{ $c->name }}</p><span class="badge bg-success">{{ $c->discount_type==='percentage'?$c->discount_value.'%':number_format($c->discount_value/100,2).' off' }}</span><small class="d-block mt-2 text-muted">Valid until {{ $c->expires_at ?: 'further notice' }}</small></div></div></div>@empty<div class="col-12"><div class="alert alert-secondary">No active coupons.</div></div>@endforelse</div>
@endsection