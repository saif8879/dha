@extends('layouts.admin')
@section('content')
<x-page-header title="Billing Details" subtitle="Latest invoice billing identity" :breadcrumbs="['Dashboard'=>'/admin/dashboard/owner-dashboard','Billing'=>'#','Details'=>'#']"/>
@if(!empty($billingDetails))<div class="card border-0 shadow-sm"><div class="card-body"><dl class="row mb-0">@foreach($billingDetails as $key=>$value)<dt class="col-md-4">{{ Illuminate\Support\Str::headline($key) }}</dt><dd class="col-md-8">{{ is_scalar($value)?$value:json_encode($value) }}</dd>@endforeach</dl></div></div>@else<div class="alert alert-info">Billing details will appear after the first verified invoice. Editing billing identity is Coming Soon.</div>@endif
@endsection