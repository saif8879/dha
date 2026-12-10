@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Branch Performance: {{ $branch->name ?? 'Branch' }}" 
    subtitle="Operational KPIs, active pipelines, closed revenue, and branch growth trajectory"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Branches' => '/admin/branches/branch-list', 'Performance' => '#']"
>
    <x-slot:actions>
        <a href="/admin/branches/branch-list" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Back</a>
    </x-slot:actions>
</x-page-header>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <x-kpi-card title="Branch Leads" :value="$leadCount" icon="bi-funnel-fill" color="emerald" trend="Active" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="Conversion Rate" :value="$conversionRate.'%'" icon="bi-graph-up-arrow" color="navy" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="Pending Follow-ups" :value="$pendingFollowups" icon="bi-calendar-check" color="primary" />
    </div>
</div>
@endsection
