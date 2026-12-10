@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">System Brand Kit Templates</h4>
        <p class="text-muted small mb-0">Default industry brand kit templates (Automotive, Real Estate, Beauty & Wellness)</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Template Title</th>
                        <th>Industry Vertical</th>
                        <th>Default Font Family</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-semibold text-navy">Luxury Real Estate Premium Kit</td>
                        <td>Real Estate</td>
                        <td>Playfair Display</td>
                        <td><span class="badge bg-success">ACTIVE</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
