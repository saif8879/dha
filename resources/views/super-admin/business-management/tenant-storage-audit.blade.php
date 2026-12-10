@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Tenant Storage Audit & Vector DB Indexing</h4>
        <p class="text-muted small mb-0">Monitor cloud storage usage (media attachments, knowledge documents, vector embeddings) per tenant</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Tenant Business</th>
                        <th>Documents Uploaded</th>
                        <th>Vector DB Vectors</th>
                        <th>Media Storage Used</th>
                        <th>Storage Limit</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-semibold text-navy">Dhanode AI Corp</td>
                        <td>42 Documents</td>
                        <td>14,200 Embeddings</td>
                        <td><span class="fw-bold text-primary">48.2 MB</span></td>
                        <td>50.0 MB Limit</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
