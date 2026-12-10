@extends('layouts.admin')
@section('content')
<x-page-header title="Connect Meta Social Account" subtitle="Secure one-time OAuth connection for pages, ad accounts, lead forms and insights." :breadcrumbs="['Meta Ads'=>route('admin.meta-ads.social-accounts'),'Connect'=>'#']" />
<div class="row justify-content-center"><div class="col-lg-7"><div class="card border-0 shadow-sm"><div class="card-body p-5 text-center">
<i class="bi bi-meta text-primary display-2"></i><h3 class="mt-3">Connect Facebook & Instagram</h3>
<p class="text-muted">Authorization uses a short-lived, single-use state and PKCE challenge. Access tokens are encrypted server-side and never sent to this browser.</p>
<form method="POST" action="{{ route('admin.meta-ads.connect') }}">@csrf<button class="btn btn-primary btn-lg"><i class="bi bi-facebook me-2"></i>Continue with Facebook</button></form>
</div></div></div></div>
@endsection