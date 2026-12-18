@extends('layouts.admin')
@section('content')
<div class="mkt-page">
<x-page-header title="Facebook & Instagram accounts" subtitle="Facebook pages, Instagram profiles and ad accounts connected to this business." :breadcrumbs="['FB & Insta Ads' => route('admin.meta-ads.campaign-list'), 'Accounts' => '#']">
    @if($accounts->isNotEmpty())
        <x-slot:actions><a href="{{ route('admin.meta-ads.connect-facebook-instagram') }}" class="btn btn-primary btn-sm"><i class="bi bi-facebook me-1" aria-hidden="true"></i>Connect Facebook</a></x-slot:actions>
    @endif
</x-page-header>
@include('admin.meta-ads._nav')
@if(session('success'))
    <div class="mkt-callout is-ok mb-3" role="status"><i class="bi bi-check-circle" aria-hidden="true"></i><span>{{ session('success') }}</span></div>
@endif

@if($accounts->isEmpty())
    <section class="mkt-panel">
        <div class="mkt-empty">
            <span class="mkt-empty-icon" aria-hidden="true"><i class="bi bi-meta"></i></span>
            <p class="mkt-empty-title">No Facebook account connected yet</p>
            <p class="mkt-empty-text">Connect once to use your Facebook pages, Instagram profiles, ad accounts and lead forms in Dhanode.</p>
            <a href="{{ route('admin.meta-ads.connect-facebook-instagram') }}" class="btn btn-primary btn-sm"><i class="bi bi-facebook me-1" aria-hidden="true"></i>Connect Facebook</a>
        </div>
    </section>
@else
    <div class="row g-3">
        @foreach($accounts as $account)
            <div class="col-xl-6">
                <section class="mkt-panel h-100 d-flex flex-column" aria-labelledby="madsAccount{{ $loop->index }}">
                    <div class="mkt-panel-head">
                        <span class="mkt-pf-text">
                            <span class="mkt-pf" data-pf="meta" aria-hidden="true"><i class="bi bi-meta"></i></span>
                            <h2 id="madsAccount{{ $loop->index }}">{{ $account->account_name ?: 'Facebook account' }}</h2>
                        </span>
                        @include('admin.meta-ads._status', ['status' => $account->status])
                    </div>
                    <div class="mkt-panel-body flex-grow-1">
                        <p class="small mkt-muted mb-3">{{ $account->ad_account_count }} active ad accounts · {{ count($account->pages) }} {{ \Illuminate\Support\Str::plural('page', count($account->pages)) }}</p>
                        @if(count($account->pages))
                            <ul class="mads-page-list">
                                @foreach($account->pages as $page)
                                    <li>
                                        <span class="fw-semibold">{{ $page['name'] ?? 'Page' }}</span>
                                        @if(! empty($page['id']))<span class="mads-id">{{ $page['id'] }}</span>@endif
                                        @if(isset($page['instagram_business_account']))
                                            <span class="mkt-pf-text small"><span class="mkt-pf is-sm" data-pf="instagram" aria-hidden="true"><i class="bi bi-instagram"></i></span>Instagram connected</span>
                                        @endif
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <p class="small mb-0">No Facebook page was shared with Dhanode. Connect Facebook again and allow your page.</p>
                        @endif
                    </div>
                    @if($account->status === 'connected')
                        <div class="mkt-panel-foot">
                            <span class="small mkt-muted">Campaign and lead history stays if you disconnect.</span>
                            <button type="button" class="btn btn-outline-danger btn-sm ms-auto" data-bs-toggle="modal" data-bs-target="#madsDisconnect{{ $loop->index }}">Disconnect<span class="visually-hidden"> {{ $account->account_name }}</span></button>
                        </div>
                    @endif
                </section>
            </div>
        @endforeach
    </div>

    @foreach($accounts as $account)
        @if($account->status === 'connected')
            <div class="modal fade" id="madsDisconnect{{ $loop->index }}" tabindex="-1" aria-labelledby="madsDisconnectTitle{{ $loop->index }}" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <form class="modal-content" method="POST" action="{{ route('admin.meta-ads.disconnect', $account->public_id) }}">@csrf
                        <div class="modal-header">
                            <h2 class="modal-title fs-5" id="madsDisconnectTitle{{ $loop->index }}">Disconnect {{ $account->account_name ?: 'this Facebook account' }}?</h2>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <p class="mb-2">Dhanode stops using this Facebook account and its ad accounts. Campaign and lead history will remain.</p>
                            <p class="small mkt-muted mb-0">You can connect it again later with Connect Facebook.</p>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light border" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-danger">Disconnect</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endforeach
@endif
</div>
@endsection
