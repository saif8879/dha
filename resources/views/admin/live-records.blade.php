@extends($reportLayout ?? 'layouts.admin')
@section('content')
<x-page-header :title="$reportTitle" :subtitle="$reportSubtitle ?? 'Saved records for the selected business and branch.'">
    <x-slot:actions><a href="{{ url()->full() }}" class="btn btn-outline-primary"><i class="bi bi-arrow-clockwise"></i> Refresh</a>@foreach(($reportLinks ?? []) as $label => $url)<a href="{{ $url }}" class="btn btn-primary">{{ $label }}</a>@endforeach</x-slot:actions>
</x-page-header>
@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
@if(!empty($reportMetrics))<div class="row g-3 mb-4">@foreach($reportMetrics as $label => $value)<div class="col-sm-6 col-xl-3"><x-kpi-card :title="$label" :value="$value" color="primary" /></div>@endforeach</div>@endif
@if(!empty($reportNote))<p class="alert alert-info">{{ $reportNote }}</p>@endif
<x-data-table :headers="array_merge(array_values($reportColumns), !empty($reportRowRoute) || !empty($reportRowForm) ? ['Actions'] : [])" :rows="$reportRows" :paginator="method_exists($reportRows, 'links') ? $reportRows : null">
    @foreach($reportRows as $row)<tr>@foreach($reportColumns as $field => $label)<td>{{ $row->$field ?? 'Not recorded' }}</td>@endforeach
    @if(!empty($reportRowRoute))<td>@if(filled($row->{$reportRowRoute['key']} ?? null))<a class="btn btn-sm btn-outline-primary" href="{{ route($reportRowRoute['name'], $row->{$reportRowRoute['key']}) }}">{{ $reportRowRoute['label'] }}</a>@endif</td>@endif
    @if(!empty($reportRowForm))<td>@if(filled($row->{$reportRowForm['key']} ?? null))<form method="post" action="{{ route($reportRowForm['name'], $row->{$reportRowForm['key']}) }}" onsubmit="return confirm(@js($reportRowForm['confirm'] ?? 'Are you sure?'));">@csrf<button class="btn btn-sm btn-outline-danger">{{ $reportRowForm['label'] }}</button></form>@endif</td>@endif
    </tr>@endforeach
</x-data-table>
@endsection
