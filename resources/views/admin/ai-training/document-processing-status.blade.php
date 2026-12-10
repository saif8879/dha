@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Document Processing & Vector Status" 
    subtitle="Monitor background text extraction, chunking, and pgvector embedding queue progress"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'AI Training' => '/admin/ai-training/ai-readiness-dashboard', 'Document Status' => '#']"
>
</x-page-header>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <x-kpi-card title="Total Documents" value="8 Ingested" trend="100% Processed" icon="bi-file-earmark-check" color="success" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="Generated Vectors" value="1,840 Vectors" trend="text-embedding-3-small" icon="bi-cpu" color="primary" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="Processing Queue" value="Idle" trend="0 Pending" icon="bi-clock-history" color="info" />
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-list-check me-2"></i>Ingested Document Queue</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Document Title</th>
                        <th>Format</th>
                        <th>Vector Chunks</th>
                        <th>Embedding Model</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><span class="fw-semibold text-navy">Company_Product_Catalog.pdf</span></td>
                        <td><span class="badge bg-light text-dark">PDF</span></td>
                        <td>420 Chunks</td>
                        <td>text-embedding-3-small (1536-dim)</td>
                        <td><span class="badge bg-success">COMPLETED</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
