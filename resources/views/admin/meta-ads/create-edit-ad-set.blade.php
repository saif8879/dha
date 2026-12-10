@extends('layouts.admin')
@section('content')
<x-page-header title="Audience & Budget · Step 2 of 4" subtitle="{{ $campaign->name }}" :breadcrumbs="['Campaigns'=>route('admin.meta-ads.campaign-list'),'Audience'=>'#']" />
@php($target=json_decode($adSet->targeting ?? '{}',true))
@if($errors->any())<div class="alert alert-danger">{{ implode(' · ',$errors->all()) }}</div>@endif
<div class="card border-0 shadow-sm"><div class="card-body p-4"><form method="POST" action="{{ route('admin.meta-ads.wizard.ad-set.store',$campaign->public_id) }}">@csrf
<div class="row g-3">
<div class="col-md-6"><label class="form-label">Ad Set Name</label><input class="form-control" name="name" required value="{{ old('name',$adSet->name ?? '') }}"></div>
<div class="col-md-6"><label class="form-label">Optimization</label><select class="form-select" name="optimization_goal"><option value="LEAD_GENERATION">Lead generation</option><option value="LINK_CLICKS">Link clicks</option><option value="CONVERSIONS">Conversions</option></select></div>
<div class="col-md-6"><label class="form-label">Locations (comma separated)</label><input class="form-control" name="location" required value="{{ old('location',implode(', ',$target['locations'] ?? [])) }}"></div>
<div class="col-md-2"><label class="form-label">Min age</label><input class="form-control" type="number" min="13" max="65" name="min_age" value="{{ old('min_age',$target['age_min'] ?? 18) }}"></div>
<div class="col-md-2"><label class="form-label">Max age</label><input class="form-control" type="number" min="13" max="65" name="max_age" value="{{ old('max_age',$target['age_max'] ?? 65) }}"></div>
<div class="col-md-2"><label class="form-label">Budget</label><input class="form-control" type="number" min="100" name="budget" value="{{ old('budget',isset($adSet)?((int)$adSet->budget_minor/100):1500) }}"></div>
<div class="col-12"><label class="form-label">Interests</label><input class="form-control" name="interests" value="{{ old('interests',implode(', ',$target['interests'] ?? [])) }}"></div>
</div><div class="mt-4"><a class="btn btn-light" href="{{ route('admin.meta-ads.create-edit-campaign',['campaign'=>$campaign->public_id]) }}">Back</a> <button class="btn btn-primary">Save & continue</button></div></form></div></div>
@endsection