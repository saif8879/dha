@extends('admin-panel.layout')
@section('title', 'AI Lead Quality & Intent Report')

@section('content')
<div class="top">
    <div>
        <a href="{{ route('platform-admin.reports.index') }}" class="subtitle">&larr; All reports</a>
        <h1 class="title">AI Lead Quality &amp; Intent Report</h1>
        <p class="subtitle">How the AI rated leads, and how many of each rating were won.</p>
    </div>
</div>

<form method="get" class="card" style="display:flex;flex-wrap:wrap;gap:10px;align-items:end;margin-bottom:16px">
    <label>Period
        <select class="input" name="period">
            @foreach(['all_time' => 'All time', 'today' => 'Today', 'last_7_days' => 'Last 7 days', 'last_30_days' => 'Last 30 days', 'this_month' => 'This month', 'last_month' => 'Last month'] as $value => $label)
                <option value="{{ $value }}" @selected($period === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </label>
    <label>Business
        <select class="input" name="business_id">
            <option value="all">All businesses</option>
            @foreach($businesses as $business)
                <option value="{{ $business->id }}" @selected((string) $businessId === (string) $business->id)>{{ $business->name }}</option>
            @endforeach
        </select>
    </label>
    <button class="btn">Apply</button>
</form>

<div class="card table-wrap" style="margin-bottom:16px">
    <b>Leads by AI temperature</b>
    <table>
        <tr><th>Temperature</th><th>Leads</th><th>Share</th><th>Average score</th><th>Won</th><th>Lost</th><th>Conversion</th></tr>
        @foreach($temperatures as $row)
            <tr><td>{{ $row->label }}</td><td>{{ number_format($row->total) }}</td><td>{{ $row->share }}%</td><td>{{ $row->score }}</td><td>{{ number_format($row->won) }}</td><td>{{ number_format($row->lost) }}</td><td>{{ $row->rate }}%</td></tr>
        @endforeach
        <tr><td><b>Total</b></td><td><b>{{ number_format($totalLeads) }}</b></td><td colspan="5"></td></tr>
    </table>
</div>

<div class="card table-wrap">
    <b>Hot leads waiting for action</b>
    <p class="subtitle">Open leads rated hot, highest score first.</p>
    <table>
        <tr><th>Lead</th><th>Business</th><th>Score</th><th>Assigned to</th><th>Created</th></tr>
        @forelse($hotLeads as $lead)
            <tr><td><a href="{{ route('platform-admin.leads.show', $lead->public_id) }}">{{ trim($lead->first_name.' '.$lead->last_name) }}</a></td><td>{{ $lead->business_name }}</td><td>{{ round($lead->score) }}</td><td>{{ $lead->assignee ?: 'Unassigned' }}</td><td>{{ \Illuminate\Support\Carbon::parse($lead->created_at)->timezone('Asia/Kolkata')->format('d M Y') }}</td></tr>
        @empty
            <tr><td colspan="5">No open hot leads in this period.</td></tr>
        @endforelse
    </table>
</div>
@endsection
