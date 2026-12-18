@extends('layouts.admin')
@section('content')
<div class="mkt-page">
<x-page-header title="Ad sync problems" subtitle="Changes that did not reach Facebook yet, and whether Dhanode will try again." :breadcrumbs="['FB & Insta Ads' => route('admin.meta-ads.campaign-list'), 'Sync problems' => '#']" />
@include('admin.meta-ads._nav')

<section class="mkt-panel" aria-labelledby="madsSyncTitle">
    <div class="mkt-panel-head">
        <div>
            <h2 id="madsSyncTitle">Failed and retrying changes</h2>
            <p>Retrying: Dhanode tries again by itself. Failed: Dhanode has stopped trying.</p>
        </div>
    </div>
    @if($operations->isEmpty())
        <div class="mkt-empty">
            <span class="mkt-empty-icon" aria-hidden="true"><i class="bi bi-check2-circle"></i></span>
            <p class="mkt-empty-title">Nothing failed</p>
            <p class="mkt-empty-text">No change to Facebook is failing or waiting to be tried again.</p>
        </div>
    @else
        <div class="table-responsive">
            <table class="table mkt-table">
                <thead>
                    <tr>
                        <th scope="col">Updated</th>
                        <th scope="col">Change</th>
                        <th scope="col">Status</th>
                        <th scope="col" class="mkt-num">Tries</th>
                        <th scope="col">What went wrong</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($operations as $row)
                        <tr>
                            <td class="text-nowrap">{{ \App\Support\IndiaTime::show($row->updated_at) }}</td>
                            <td>{{ \Illuminate\Support\Str::ucfirst(str_replace('_', ' ', $row->operation)) }}</td>
                            <td>@include('admin.meta-ads._status', ['status' => $row->status])</td>
                            <td class="mkt-num">{{ $row->attempts }}</td>
                            <td>{{ $row->error_message ?: ($row->status === 'retrying' ? 'Dhanode will try again by itself.' : 'No error message was saved.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if($operations->hasPages())<div class="mkt-panel-foot">{{ $operations->links() }}</div>@endif
    @endif
</section>
</div>
@endsection
