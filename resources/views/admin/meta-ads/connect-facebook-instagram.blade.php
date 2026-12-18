@extends('layouts.admin')
@section('content')
<div class="mkt-page">
<x-page-header title="Connect Facebook & Instagram" subtitle="Connect once to use your pages, ad accounts, lead forms and ad results." :breadcrumbs="['FB & Insta Ads' => route('admin.meta-ads.campaign-list'), 'Connect' => '#']" />
@include('admin.meta-ads._nav')

<section class="mkt-panel mads-connect" aria-labelledby="madsConnectTitle">
    <div class="mkt-panel-body p-4">
        <div class="d-flex align-items-center gap-3 mb-3">
            <span class="mkt-pf is-lg" data-pf="meta" aria-hidden="true"><i class="bi bi-meta"></i></span>
            <div>
                <h2 class="h5 fw-bold mb-0" id="madsConnectTitle">Connect Facebook &amp; Instagram</h2>
                <p class="small mkt-muted mb-0">You will log in on Facebook and come back here.</p>
            </div>
        </div>
        <p class="small mb-2">On Facebook you choose what Dhanode may use:</p>
        <ul class="mb-3">
            <li>your Facebook pages and the Instagram profiles linked to them</li>
            <li>your ad accounts, to create campaigns</li>
            <li>your lead forms and the leads they collect</li>
        </ul>
        <p class="small mkt-muted mb-0"><i class="bi bi-shield-lock me-1" aria-hidden="true"></i>We never see or store your Facebook password.</p>
    </div>
    <form method="POST" action="{{ route('admin.meta-ads.connect') }}" class="mkt-panel-foot">@csrf
        <a class="btn btn-light border" href="{{ route('admin.meta-ads.social-accounts') }}">See connected accounts</a>
        <button type="submit" class="btn btn-primary ms-auto"><i class="bi bi-facebook me-2" aria-hidden="true"></i>Continue with Facebook</button>
    </form>
</section>
</div>
@endsection
