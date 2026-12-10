@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Customer Churn & Re-engagement Scores" 
    subtitle="AI-calculated churn risk scores and re-engagement propensity for existing accounts"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Feedback' => '#', 'Scores' => '#']"
>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-speedometer2 me-2"></i>Account Churn Risk Scores</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Customer Name</th>
                        <th>Days Since Last Service</th>
                        <th>Churn Risk Level</th>
                        <th>Re-engagement Score</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <div class="fw-semibold text-navy">Sanjay Verma</div>
                            <small class="text-muted">sanjay@example.com</small>
                        </td>
                        <td>94 Days</td>
                        <td><span class="badge bg-danger">HIGH CHURN RISK</span></td>
                        <td><span class="fw-bold text-danger">32 / 100</span></td>
                        <td class="text-end">
                            <a href="/admin/feedback-re-engagement/create-campaign" class="btn btn-sm btn-outline-danger"><i class="bi bi-gift"></i> Send Winback Offer</a>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
