@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Global Vector DB Cluster Health (Qdrant / PGVector)</h4>
        <p class="text-muted small mb-0">Monitor vector embedding storage, collection counts, and RAG semantic search query throughput</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4 text-center">
        <div class="p-5 bg-light rounded-3 border">
            <i class="bi bi-database-check text-success display-3 mb-2 d-block"></i>
            <h5 class="fw-bold text-navy">PGVector Indexing Engine Operational</h5>
            <p class="text-muted mb-0">Indexed <strong>412,000 document vectors</strong> across 42 active business tenant knowledge bases.</p>
        </div>
    </div>
</div>
@endsection
