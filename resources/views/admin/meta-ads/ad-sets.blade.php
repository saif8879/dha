@extends('layouts.admin')

@section('content')
<div class="mkt-page">
<x-page-header
    title="Ad sets"
    subtitle="The audience (locations, age range, interests) and budget saved in step 2 of each campaign. They are kept in Dhanode and not sent to Meta yet."
    :breadcrumbs="['FB & Insta Ads' => route('admin.meta-ads.campaign-list'), 'Ad sets' => '#']"
>
    <x-slot:actions>
        <a href="{{ route('admin.meta-ads.create-edit-campaign') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Create campaign</a>
    </x-slot:actions>
</x-page-header>
@include('admin.meta-ads._nav')

<section class="mkt-panel" aria-labelledby="madsAdSetsTitle">
    <div class="mkt-panel-head">
        <div>
            <h2 id="madsAdSetsTitle">Ad sets</h2>
            <p>Each campaign has one ad set.</p>
        </div>
    </div>
    @if($adSets->isEmpty())
        <div class="mkt-empty">
            <span class="mkt-empty-icon" aria-hidden="true"><i class="bi bi-people"></i></span>
            <p class="mkt-empty-title">No ad sets yet</p>
            <p class="mkt-empty-text">An ad set is made in step 2 of a campaign, where you choose the audience and budget. Create a campaign to add one.</p>
        </div>
    @else
        <div class="table-responsive">
            <table class="table mkt-table">
                <thead>
                    <tr>
                        <th scope="col">Ad set</th>
                        <th scope="col">Locations</th>
                        <th scope="col">Age</th>
                        <th scope="col" class="mkt-num">Budget</th>
                        <th scope="col">Campaign</th>
                        <th scope="col">Status</th>
                        <th scope="col"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($adSets as $set)
                        @php($target = json_decode($set->targeting ?? '{}', true) ?: [])
                        <tr>
                            <td>
                                <strong>{{ $set->name }}</strong>
                                @if(! empty($target['interests']))<span class="mads-cell-sub">Interests: {{ implode(', ', (array) $target['interests']) }}</span>@endif
                            </td>
                            <td>{{ implode(', ', (array) ($target['locations'] ?? [])) ?: 'Not set' }}</td>
                            <td class="text-nowrap">{{ $target['age_min'] ?? 18 }} to {{ $target['age_max'] ?? 65 }}</td>
                            <td class="mkt-num">{{ $set->campaign_currency }} {{ number_format(((int) $set->budget_minor) / 100, 2) }}</td>
                            <td>{{ $set->campaign_name }}</td>
                            <td>@include('admin.meta-ads._status', ['status' => $set->status ?? 'draft'])</td>
                            <td class="text-end"><a href="{{ route('admin.meta-ads.wizard.ad-set', $set->campaign_public_id) }}" class="btn btn-sm btn-outline-secondary">Open<span class="visually-hidden"> {{ $set->name }}</span></a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</section>
</div>
@endsection
