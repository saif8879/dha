@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Employee My Dashboard" 
    subtitle="Personal assigned leads, scheduled follow-ups, and performance ratings"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Employee Dashboard' => '#']"
/>

<div class="row g-4 mb-4">
    <div class="col-md-6 col-lg-6">
        <x-kpi-card title="My Assigned Leads" :value="$myLeads" icon="bi-person-badge" color="navy" />
    </div>
    <div class="col-md-6 col-lg-6">
        <x-kpi-card title="My Pending Tasks" :value="$pendingFollowups" icon="bi-clock-history" color="warning" />
    </div>
</div>
@endsection
