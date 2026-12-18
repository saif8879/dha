@extends('layouts.admin')
@section('content')
@php($objectiveLabels = ['OUTCOME_LEADS' => 'Leads', 'OUTCOME_TRAFFIC' => 'Traffic', 'OUTCOME_SALES' => 'Sales'])
<div class="mkt-page">
<x-page-header title="FB & Insta Ads" subtitle="Run ads on Facebook and Instagram. Save a draft any time and finish it later." :breadcrumbs="['FB & Insta Ads' => '#', 'Campaigns' => '#']">
    <x-slot:actions>
        <a href="{{ route('admin.meta-ads.connect-facebook-instagram') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-facebook me-1" aria-hidden="true"></i>Connect Facebook</a>
        <a href="{{ route('admin.meta-ads.create-edit-campaign') }}" class="btn btn-primary btn-sm"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>Create campaign</a>
    </x-slot:actions>
</x-page-header>
@include('admin.meta-ads._nav')

<section class="mkt-panel" aria-labelledby="madsCampaignsTitle">
    <div class="mkt-panel-head">
        <div>
            <h2 id="madsCampaignsTitle">Campaigns</h2>
            @if($campaigns->total())<p>{{ $campaigns->total() }} {{ \Illuminate\Support\Str::plural('campaign', $campaigns->total()) }}, newest first.</p>@endif
        </div>
    </div>
    @if($campaigns->isEmpty())
        <div class="mkt-empty">
            <span class="mkt-empty-icon" aria-hidden="true"><i class="bi bi-megaphone"></i></span>
            <p class="mkt-empty-title">No campaigns yet</p>
            <p class="mkt-empty-text">Connect Facebook and choose an ad account first, then create your first campaign. Drafts are saved, so you can finish later.</p>
            <div class="d-flex flex-wrap justify-content-center gap-2">
                <a href="{{ route('admin.meta-ads.connect-facebook-instagram') }}" class="btn btn-outline-secondary btn-sm">Connect Facebook</a>
                <a href="{{ route('admin.meta-ads.ad-accounts') }}" class="btn btn-outline-secondary btn-sm">See ad accounts</a>
            </div>
        </div>
    @else
        <div class="table-responsive">
            <table class="table mkt-table">
                <thead>
                    <tr>
                        <th scope="col">Campaign</th>
                        <th scope="col">Ad account</th>
                        <th scope="col" class="mkt-num">Daily budget</th>
                        <th scope="col">Status</th>
                        <th scope="col">Meta campaign ID</th>
                        <th scope="col"><span class="visually-hidden">Actions</span></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($campaigns as $row)
                        <tr>
                            <td>
                                <strong>{{ $row->name }}</strong>
                                <span class="mads-cell-sub">Goal: {{ $objectiveLabels[$row->objective] ?? (\Illuminate\Support\Str::headline(\Illuminate\Support\Str::lower(\Illuminate\Support\Str::after((string) $row->objective, 'OUTCOME_'))) ?: 'Not set') }}</span>
                            </td>
                            <td>
                                {{ $row->ad_account_name ?: '—' }}
                                @if($row->ad_account_provider_id)<span class="mads-cell-sub">{{ $row->ad_account_provider_id }}</span>@endif
                            </td>
                            <td class="mkt-num">{{ $row->currency ?: $row->ad_account_currency }} {{ number_format(((int) $row->daily_budget_minor) / 100, 2) }}<span class="mads-cell-sub">per day</span></td>
                            <td>@include('admin.meta-ads._status', ['status' => $row->status])</td>
                            <td>@if($row->provider_campaign_id)<span class="mads-id">{{ $row->provider_campaign_id }}</span>@else<span class="mkt-muted">Not sent yet</span>@endif</td>
                            <td class="text-end">
                                @if($row->status === 'draft')
                                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.meta-ads.create-edit-campaign', ['campaign' => $row->public_id]) }}">Resume<span class="visually-hidden"> {{ $row->name }}</span></a>
                                @else
                                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.meta-ads.wizard.review', $row->public_id) }}">View<span class="visually-hidden"> {{ $row->name }}</span></a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if($campaigns->hasPages())<div class="mkt-panel-foot">{{ $campaigns->links() }}</div>@endif
    @endif
</section>
</div>
@endsection
