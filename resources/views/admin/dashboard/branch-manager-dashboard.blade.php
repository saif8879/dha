@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Branch Manager Dashboard" 
    subtitle="Branch-scoped metrics, employee assignments, and local lead pipeline"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Branch Dashboard' => '#']"
/>

<div class="row g-4 mb-4">
    <div class="col-md-6 col-lg-4">
        <x-kpi-card title="Branch Leads" :value="$branchLeads" icon="bi-funnel" color="navy" />
    </div>
    <div class="col-md-6 col-lg-4">
        <x-kpi-card title="Branch Team Members" :value="$branchMembers" icon="bi-people" color="emerald" />
    </div>
    <div class="col-md-6 col-lg-4">
        <x-kpi-card title="Pending Follow-ups" :value="$branchFollowups" icon="bi-calendar-check" color="warning" />
    </div>
</div>
@endsection
