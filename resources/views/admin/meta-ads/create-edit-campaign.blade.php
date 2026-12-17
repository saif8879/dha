@extends('layouts.admin')
@section('content')
<x-page-header title="New ad campaign · Step 1 of 4" subtitle="Choose your Facebook ad account. Your draft is saved, so you can finish it later." :breadcrumbs="['FB & Insta Ads' => route('admin.meta-ads.campaign-list'), 'Campaign' => '#']" />
@include('admin.meta-ads._nav')
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<div class="card border-0 shadow-sm"><div class="card-body p-4">
@if($adAccounts->isEmpty())<div class="alert alert-warning d-flex flex-wrap align-items-center justify-content-between gap-2" data-meta-connect-banner><span>Connect Facebook and choose an active ad account before you create a campaign.</span><span class="d-flex flex-wrap gap-2"><a href="{{ route('admin.meta-ads.connect-facebook-instagram') }}" class="btn btn-primary btn-sm"><i class="bi bi-facebook me-1"></i>Connect Facebook</a><a href="{{ route('admin.meta-ads.ad-accounts') }}" class="btn btn-outline-secondary btn-sm">See ad accounts</a></span></div>@endif
<form method="POST" action="{{ route('admin.meta-ads.wizard.campaign.store') }}">@csrf
<input type="hidden" name="campaign" value="{{ old('campaign', $campaign->public_id ?? '') }}">
<div class="row g-3">
<div class="col-md-6"><label class="form-label">Ad account</label><select class="form-select" name="ad_account_id" required><option value="">Choose an ad account</option>@foreach($adAccounts as $a)<option value="{{ $a->id }}" @selected(old('ad_account_id',$campaign->ad_account_id ?? null)==$a->id)>{{ $a->name }} ({{ $a->provider_ad_account_id }})</option>@endforeach</select></div>
<div class="col-md-6"><label class="form-label">Campaign Name</label><input class="form-control" name="name" maxlength="255" required value="{{ old('name',$campaign->name ?? '') }}"></div>
<div class="col-md-4"><label class="form-label">Objective</label><select class="form-select" name="objective">@foreach(['OUTCOME_LEADS'=>'Leads','OUTCOME_TRAFFIC'=>'Traffic','OUTCOME_SALES'=>'Sales'] as $v=>$l)<option value="{{ $v }}" @selected(old('objective',$campaign->objective ?? 'OUTCOME_LEADS')===$v)>{{ $l }}</option>@endforeach</select></div>
<div class="col-md-4"><label class="form-label">Daily Budget</label><input class="form-control" type="number" min="100" step=".01" name="daily_budget" value="{{ old('daily_budget',isset($campaign)?((int)$campaign->daily_budget_minor/100):1500) }}" required></div>
<div class="col-md-2"><label class="form-label">Starts</label><input class="form-control" type="date" name="starts_at" value="{{ old('starts_at',$campaign->starts_at ?? '') }}"></div>
<div class="col-md-2"><label class="form-label">Ends</label><input class="form-control" type="date" name="ends_at" value="{{ old('ends_at',$campaign->ends_at ?? '') }}"></div>
<div class="col-12"><label class="form-label d-block">Placements</label>@foreach(['facebook','instagram','messenger','audience_network'] as $p)<label class="me-4"><input type="checkbox" name="platforms[]" value="{{ $p }}" @checked(in_array($p,old('platforms',json_decode($campaign->metadata ?? '{}',true)['platforms'] ?? ['facebook','instagram'])))> {{ ucfirst(str_replace('_',' ',$p)) }}</label>@endforeach</div>
</div><button class="btn btn-primary mt-4" @disabled($adAccounts->isEmpty())>Save draft & continue</button></form>
</div></div>
@endsection