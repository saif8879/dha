@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Global Platform Knowledge Base Articles</h4>
        <p class="text-muted small mb-0">Public help documentation and how-to guides for business admin users</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Article Title</th>
                        <th>Category</th>
                        <th>Views</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-semibold text-navy">How to Connect Meta WABA & WhatsApp Cloud API</td>
                        <td>WhatsApp Setup</td>
                        <td>4,890 Views</td>
                        <td><span class="badge bg-success">PUBLISHED</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
