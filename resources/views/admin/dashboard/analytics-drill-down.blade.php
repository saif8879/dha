@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Analytics Drill-down" 
    subtitle="Detailed conversion analytics, lead channel distribution, and response time metrics"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Analytics Drill-down' => '#']"
/>

<div class="card card-custom p-4">
    <h5 class="fw-bold text-navy mb-3"><i class="bi bi-bar-chart-line me-2 text-teal"></i> Lead Acquisition by Source</h5>
    <x-data-table :headers="['Source', 'Total Leads', 'Percentage']" :rows="$leadSources">
        @foreach($leadSources as $s)
            <tr>
                <td><span class="fw-semibold text-navy">{{ $s->label }}</span></td>
                <td>{{ $s->count }}</td>
                <td><span class="badge bg-light text-dark">{{ $leadSources->sum('count') ? round($s->count / $leadSources->sum('count') * 100, 1) : 0 }}%</span></td>
            </tr>
        @endforeach
    </x-data-table>
</div>
@endsection
