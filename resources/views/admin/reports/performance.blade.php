@extends('layouts.admin')

@section('content')
<x-page-header title="Performance Review" subtitle="How each team member is handling the leads assigned to them." :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Reports' => route('admin.business-reports.index'), 'Performance review' => '#']">
    <x-slot:actions><a class="btn btn-navy btn-sm" href="{{ route('admin.business-reports.export', ['period' => $period]) }}"><i class="bi bi-download me-1"></i>Download CSV</a></x-slot:actions>
</x-page-header>

@include('admin.reports.partials.period', ['target' => route('admin.business-reports.performance')])

<div class="card card-custom p-3">
    <div class="table-responsive"><table class="table align-middle mb-0">
        <thead><tr><th>Employee</th><th class="text-end">Leads</th><th class="text-end">Contacted</th><th class="text-end">Won</th><th class="text-end">Lost</th><th class="text-end">Conversion</th><th class="text-end">Follow-ups done</th><th class="text-end">Overdue</th><th class="text-end">Average first contact</th></tr></thead>
        <tbody>
        @forelse($employees as $row)
            <tr>
                <td class="fw-semibold text-navy">{{ $row->name }}</td>
                <td class="text-end">{{ $row->total }}</td>
                <td class="text-end">{{ $row->contacted }}</td>
                <td class="text-end">{{ $row->won }}</td>
                <td class="text-end">{{ $row->lost }}</td>
                <td class="text-end">{{ $row->rate }}%</td>
                <td class="text-end">{{ $row->followups_done }}</td>
                <td class="text-end {{ $row->followups_overdue ? 'text-danger fw-semibold' : '' }}">{{ $row->followups_overdue }}</td>
                <td class="text-end">{{ $row->first_contact_hours === null ? 'No contact yet' : $row->first_contact_hours.' h' }}</td>
            </tr>
        @empty
            <tr><td colspan="9" class="text-center text-muted py-5">No leads were assigned to the team in this period.</td></tr>
        @endforelse
        </tbody>
    </table></div>
</div>
<p class="text-muted small mt-3 mb-0">Leads are counted by the date they were created. A lead is contacted once a call, WhatsApp, email or meeting is saved on it.</p>
@endsection
