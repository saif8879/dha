@extends('layouts.admin')
@section('content')
<x-page-header title="Facebook & Instagram accounts" subtitle="Facebook pages, Instagram profiles and ad accounts connected to this business." :breadcrumbs="['FB & Insta Ads'=>route('admin.meta-ads.campaign-list'),'Accounts'=>'#']"><x-slot:actions><a href="{{ route('admin.meta-ads.connect-facebook-instagram') }}" class="btn btn-primary btn-sm"><i class="bi bi-facebook me-1"></i>Connect Facebook</a></x-slot:actions></x-page-header>
@include('admin.meta-ads._nav')
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<div class="row g-3">@forelse($accounts as $account)<div class="col-lg-6"><div class="card border-0 shadow-sm h-100"><div class="card-body">
<div class="d-flex justify-content-between"><div><h5>{{ $account->account_name }}</h5><span class="badge {{ $account->status==='connected'?'bg-success':'bg-secondary' }}">{{ strtoupper($account->status) }}</span></div><i class="bi bi-meta fs-1 text-primary"></i></div>
<div class="mt-3 text-muted">{{ $account->ad_account_count }} active ad accounts · {{ count($account->pages) }} pages</div>
<ul class="mt-3">@foreach($account->pages as $page)<li>{{ $page['name'] ?? 'Page' }} <code>{{ $page['id'] ?? '' }}</code>@if(isset($page['instagram_business_account'])) · Instagram connected @endif</li>@endforeach</ul>
@if($account->status==='connected')<form method="POST" action="{{ route('admin.meta-ads.disconnect',$account->public_id) }}" onsubmit="return confirm('Disconnect this Facebook account? Campaign and lead history will remain.')">@csrf<button class="btn btn-outline-danger btn-sm">Disconnect</button></form>@endif
</div></div></div>@empty<div class="col-12"><div class="alert alert-info d-flex flex-wrap align-items-center justify-content-between gap-2"><span>No Facebook account connected yet.</span><a href="{{ route('admin.meta-ads.connect-facebook-instagram') }}" class="btn btn-primary btn-sm">Connect Facebook</a></div></div>@endforelse</div>
@endsection