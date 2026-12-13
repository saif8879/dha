@extends('layouts.admin')
@section('content')
<x-page-header title="Credit Ledger" subtitle="Every debit, credit, reservation settlement and refund" :breadcrumbs="['Dashboard'=>'/admin/dashboard/owner-dashboard','Billing'=>'#','Ledger'=>'#']"/>
<div class="card border-0 shadow-sm">@include('admin.billing-credits._transactions')<div class="card-footer">{{ $transactions->links() }}</div></div>
@endsection