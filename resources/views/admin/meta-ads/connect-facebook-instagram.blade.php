@extends('layouts.admin')
@section('content')
<x-page-header title="Connect Facebook & Instagram" subtitle="Connect once to use your pages, ad accounts, lead forms and ad results." :breadcrumbs="['FB & Insta Ads'=>route('admin.meta-ads.campaign-list'),'Connect'=>'#']" />
@include('admin.meta-ads._nav')
<div class="row justify-content-center"><div class="col-lg-7"><div class="card border-0 shadow-sm"><div class="card-body p-5 text-center">
<i class="bi bi-meta text-primary display-2"></i><h3 class="mt-3">Connect Facebook & Instagram</h3>
<p class="text-muted">You will log in to Facebook and choose the pages and ad accounts Dhanode may use. We never see or store your Facebook password.</p>
<form method="POST" action="{{ route('admin.meta-ads.connect') }}">@csrf<button class="btn btn-primary btn-lg"><i class="bi bi-facebook me-2"></i>Continue with Facebook</button></form>
</div></div></div></div>
@endsection