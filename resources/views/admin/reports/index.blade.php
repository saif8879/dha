@extends('layouts.admin')

@section('content')
<x-page-header title="Business Reports" subtitle="Leads, sources, branches and team results of the selected business." :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Reports' => '#']">
    <x-slot:actions>
        <a class="btn btn-outline-navy btn-sm" href="{{ route('admin.business-reports.performance', ['period' => $period]) }}"><i class="bi bi-person-lines-fill me-1"></i>Performance review</a>
        <a class="btn btn-navy btn-sm" href="{{ route('admin.business-reports.export', ['period' => $period]) }}"><i class="bi bi-download me-1"></i>Download CSV</a>
    </x-slot:actions>
</x-page-header>

@include('admin.reports.partials.period', ['target' => route('admin.business-reports.index')])

<div class="row g-3 mb-4">
    <div class="col-6 col-xl-3"><x-kpi-card title="Leads" :value="number_format($totals->total)" icon="bi-funnel" color="navy" /></div>
    <div class="col-6 col-xl-3"><x-kpi-card title="Open" :value="number_format($totals->open)" icon="bi-hourglass-split" color="primary" /></div>
    <div class="col-6 col-xl-3"><x-kpi-card title="Won" :value="number_format($totals->won)" icon="bi-trophy" color="emerald" /></div>
    <div class="col-6 col-xl-3"><x-kpi-card title="Conversion" :value="$rate.'%'" icon="bi-graph-up-arrow" color="teal" /></div>
</div>

<div class="row g-4">
    <div class="col-lg-6">@include('admin.reports.partials.outcomes', ['title' => 'Lead sources', 'rows' => $sources])</div>
    <div class="col-lg-6">@include('admin.reports.partials.outcomes', ['title' => 'Branches', 'rows' => $branches])</div>
    <div class="col-lg-6">
        <div class="card card-custom p-4 h-100">
            <h2 class="h6 fw-bold text-navy mb-3">Leads by stage</h2>
            @forelse($stages as $stage)
                <div class="mb-3">
                    <div class="d-flex justify-content-between small"><span>{{ $stage->label }}</span><strong>{{ $stage->total }}</strong></div>
                    <div class="progress mt-1" style="height:8px" role="progressbar" aria-label="{{ $stage->label }}" aria-valuenow="{{ $stage->total }}" aria-valuemin="0" aria-valuemax="{{ $totals->total }}"><div class="progress-bar bg-teal" style="width:{{ round($stage->total / max(1, $totals->total) * 100) }}%"></div></div>
                </div>
            @empty
                <p class="text-muted mb-0">No leads in this period.</p>
            @endforelse
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card card-custom p-4 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3"><h2 class="h6 fw-bold text-navy mb-0">Team results</h2><a class="small" href="{{ route('admin.business-reports.performance', ['period' => $period]) }}">Full review</a></div>
            <div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>Employee</th><th class="text-end">Leads</th><th class="text-end">Won</th><th class="text-end">Conversion</th></tr></thead><tbody>
                @forelse($employees->take(6) as $row)
                    <tr><td>{{ $row->name }}</td><td class="text-end">{{ $row->total }}</td><td class="text-end">{{ $row->won }}</td><td class="text-end">{{ $row->rate }}%</td></tr>
                @empty
                    <tr><td colspan="4" class="text-muted">No assigned leads in this period.</td></tr>
                @endforelse
            </tbody></table></div>
        </div>
    </div>
</div>
@endsection
