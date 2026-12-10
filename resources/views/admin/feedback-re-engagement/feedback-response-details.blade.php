@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Customer Feedback Response Details" 
    subtitle="Detailed view of customer survey submission, star rating, and verbatim comment feedback"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Feedback' => '/admin/feedback-re-engagement/feedback-forms', 'Response' => '#']"
>
    <x-slot:actions>
        <a href="/admin/feedback-re-engagement/feedback-requests" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Back to Dispatches</a>
    </x-slot:actions>
</x-page-header>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-body p-4 text-center">
                <div class="avatar bg-success text-white rounded-circle mx-auto mb-3 d-flex align-items-center justify-content-center" style="width: 56px; height: 56px; font-size: 24px;">
                    <i class="bi bi-star-fill"></i>
                </div>
                <h5 class="fw-bold text-navy mb-1">Rahul Sharma</h5>
                <span class="badge bg-light text-dark mb-3">+91 9876543210</span>

                <div class="py-3 border-top border-bottom my-3">
                    <div class="text-warning fs-3 mb-2">
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-fill"></i>
                        <i class="bi bi-star-fill"></i>
                    </div>
                    <h6 class="fw-bold text-navy">Score: 5 / 5 Stars (Promoter)</h6>
                    <p class="text-secondary bg-light p-3 rounded-3 border mt-3 mb-0">"Excellent service! The WhatsApp AI bot handles our customer inquiries seamlessly. Very impressed with the onboarding support."</p>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
