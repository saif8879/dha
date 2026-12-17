@extends('layouts.admin')
@section('content')
<x-page-header title="Wallet history" subtitle="Every time credits were added to or used from your wallet" :breadcrumbs="['Dashboard'=>'/admin/dashboard/owner-dashboard','Wallet'=>route('admin.billing-credits.credit-wallet'),'History'=>'#']"/>
<div class="card border-0 shadow-sm">@include('admin.billing-credits._transactions')<div class="card-footer">{{ $transactions->links() }}</div></div>
@endsection