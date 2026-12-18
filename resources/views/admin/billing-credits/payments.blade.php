@extends('layouts.admin')
@section('content')
<x-page-header title="Payments" subtitle="Verified provider settlement records" :breadcrumbs="['Dashboard'=>'/admin/dashboard/owner-dashboard','Billing'=>'#','Payments'=>'#']"/>
<div class="card border-0 shadow-sm"><div class="table-responsive"><table class="table align-middle"><thead><tr><th>Provider reference</th><th>Amount</th><th>Method</th><th>Status</th><th>Paid at</th></tr></thead><tbody>@forelse($payments as $p)<tr><td>{{ $p->provider_payment_id ?: $p->public_id }}</td><td>{{ \App\Services\Billing\MonthlyBundle::recordedMoney((int) $p->amount_minor, (string) $p->currency) }}</td><td>{{ $p->method ?: '—' }}</td><td>{{ strtoupper($p->status) }}</td><td>{{ \App\Support\IndiaTime::show($p->paid_at) }}</td></tr>@empty<tr><td colspan="5" class="text-center text-muted">No verified payments.</td></tr>@endforelse</tbody></table></div><div class="card-footer">{{ $payments->links() }}</div></div>
@endsection
