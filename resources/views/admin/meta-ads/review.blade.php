@extends('layouts.admin')
@section('content')
<x-page-header title="Review & Publish · Step 4 of 4" subtitle="Confirm the complete Meta campaign draft before queued publishing." :breadcrumbs="['Campaigns'=>route('admin.meta-ads.campaign-list'),'Review'=>'#']" />
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
<div class="row g-3">
@foreach([['Campaign',$campaign->name,$campaign->objective],['Ad Account',$adAccount->name ?? 'Missing',$adAccount->provider_ad_account_id ?? ''],['Audience',$adSet->name ?? 'Missing',$adSet ? 'Budget '.number_format($adSet->budget_minor/100,2) : ''],['Creative',$creative->name ?? 'Missing',$creative->headline ?? '']] as $card)
<div class="col-md-6"><div class="card h-100 border-0 shadow-sm"><div class="card-body"><div class="text-muted small">{{ $card[0] }}</div><h5>{{ $card[1] }}</h5><p class="mb-0">{{ $card[2] }}</p></div></div></div>
@endforeach
</div>
@if($operation)<div class="alert mt-4 {{ $operation->status === 'failed' ? 'alert-danger' : 'alert-info' }}">Publish status: <strong>{{ strtoupper($operation->status) }}</strong>@if($operation->error_message)<div>{{ $operation->error_message }}</div>@endif</div>@endif
<div class="mt-4"><a class="btn btn-light" href="{{ route('admin.meta-ads.wizard.creative',$campaign->public_id) }}">Back</a>
@if(!$campaign->provider_campaign_id)<form class="d-inline" method="POST" action="{{ route('admin.meta-ads.wizard.publish',$campaign->public_id) }}">@csrf<button class="btn btn-primary" @disabled(!$adSet || !$creative)>Queue publish to Meta</button></form>@else<span class="badge bg-success p-2">Published: {{ $campaign->provider_campaign_id }}</span>@endif</div>
@endsection
