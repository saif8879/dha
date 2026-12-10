@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">RAG Retrieval & LLM Latency Telemetry</h4>
        <p class="text-muted small mb-0">Breakdown of retrieval latency, embedding creation time, and LLM token generation speed</p>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <x-kpi-card title="Vector Search Latency" value="18 ms" trend="Fast Retrieval" icon="bi-search" color="success" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="LLM Time To First Token" value="320 ms" trend="p95 Latency" icon="bi-lightning-charge" color="primary" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="Tokens / Sec" value="48.5 T/s" trend="Optimal Stream" icon="bi-speedometer" color="info" />
    </div>
</div>
@endsection
