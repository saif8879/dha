@extends('layouts.admin')
@section('content')
<x-page-header title="Meta Sync & Error Monitor" subtitle="Actionable provider errors and automatic retry state." :breadcrumbs="['Meta Ads'=>route('admin.meta-ads.campaign-list'),'Errors'=>'#']" />
<div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Updated</th><th>Operation</th><th>Status</th><th>Attempts</th><th>Actionable error</th></tr></thead><tbody>
@forelse($operations as $row)<tr><td>{{ \App\Support\IndiaTime::show($row->updated_at) }}</td><td>{{ str_replace('_',' ',$row->operation) }}</td><td><span class="badge {{ $row->status==='failed'?'bg-danger':'bg-warning text-dark' }}">{{ strtoupper($row->status) }}</span></td><td>{{ $row->attempts }}</td><td>{{ $row->error_message ?: 'Retry scheduled automatically.' }}</td></tr>
@empty<tr><td colspan="5" class="text-center p-5 text-muted">No failed Meta operations.</td></tr>@endforelse
</tbody></table></div><div class="card-footer">{{ $operations->links() }}</div></div>
@endsection