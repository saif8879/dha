@extends('layouts.admin')

@section('content')
<div class="mkt-page">
<x-page-header
    title="Ads"
    subtitle="Ads that run on Facebook and Instagram, with their headline, button and campaign."
    :breadcrumbs="['FB & Insta Ads' => route('admin.meta-ads.campaign-list'), 'Ads' => '#']"
>
    <x-slot:actions>
        <a href="{{ route('admin.meta-ads.create-edit-campaign') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Create campaign</a>
    </x-slot:actions>
</x-page-header>
@include('admin.meta-ads._nav')

<section class="mkt-panel" aria-labelledby="madsAdsTitle">
    <div class="mkt-panel-head">
        <h2 id="madsAdsTitle">Your ads</h2>
    </div>
    @if($ads->isEmpty())
        <div class="mkt-empty">
            <span class="mkt-empty-icon" aria-hidden="true"><i class="bi bi-badge-ad"></i></span>
            <p class="mkt-empty-title">No ads yet</p>
            <p class="mkt-empty-text">Dhanode does not create ads in Meta yet. A campaign sends only its name and goal to Meta, as a paused campaign. The ad text you write in step 3 is saved under Ad creatives.</p>
            <a href="{{ route('admin.meta-ads.ad-creatives') }}" class="btn btn-outline-secondary btn-sm">See ad creatives</a>
        </div>
    @else
        <div class="table-responsive">
            <table class="table mkt-table">
                <thead>
                    <tr>
                        <th scope="col">Ad</th>
                        <th scope="col">Button</th>
                        <th scope="col">Campaign</th>
                        <th scope="col">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($ads as $ad)
                        <tr>
                            <td><strong>{{ $ad->name }}</strong>@if($ad->headline)<span class="mads-cell-sub">{{ $ad->headline }}</span>@endif</td>
                            <td>{{ $ad->call_to_action ? \Illuminate\Support\Str::headline(\Illuminate\Support\Str::lower($ad->call_to_action)) : 'Not set' }}</td>
                            <td>{{ $ad->campaign_name ?? 'Not set' }}</td>
                            <td>@include('admin.meta-ads._status', ['status' => $ad->status ?? 'draft'])</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
</div>
@endsection
