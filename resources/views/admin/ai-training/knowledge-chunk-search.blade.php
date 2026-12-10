@extends('layouts.admin')

@section('content')
<x-page-header 
    title="RAG Vector Chunk Search Inspector" 
    subtitle="Test semantic cosine similarity vector search queries against your pgvector database embeddings"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'AI Training' => '/admin/ai-training/ai-readiness-dashboard', 'Vector Search' => '#']"
>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3 mb-4">
    <div class="card-body p-4">
        <form action="#" method="GET">
            <label class="form-label fw-semibold">Semantic Search Query</label>
            <div class="input-group">
                <input type="text" class="form-control form-control-lg" placeholder="e.g. What are the refund terms for monthly subscription?" value="refund terms monthly subscription">
                <button class="btn btn-navy" type="submit"><i class="bi bi-search me-1"></i> Search Vectors</button>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-diagram-3 me-2"></i>Top Matching Vector Chunks (Cosine Similarity)</h6>
    </div>
    <div class="card-body">
        <div class="list-group list-group-flush">
            <div class="list-group-item px-0 py-3">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="badge bg-success-subtle text-success border border-success-subtle">Similarity Score: 0.942 (Match)</span>
                    <small class="text-muted">Source: Company_Policies_2026.pdf (Chunk #14)</small>
                </div>
                <p class="mb-0 text-dark bg-light p-3 rounded-3 border small">"...Clients may request a full refund within 14 days of purchase. Monthly subscription plans can be cancelled anytime without penalty fees..."</p>
            </div>
        </div>
    </div>
</div>
@endsection
