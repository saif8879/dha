@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Create Customer Feedback Form" 
    subtitle="Design rating scales, open comment questions, and automated trigger conditions"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Feedback' => '/admin/feedback-re-engagement/feedback-forms', 'Create Form' => '#']"
>
    <x-slot:actions>
        <a href="/admin/feedback-re-engagement/feedback-forms" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Back to Forms</a>
    </x-slot:actions>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4">
        <form action="#" method="POST">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Survey Form Title <span class="text-danger">*</span></label>
                    <input type="text" name="title" class="form-control" placeholder="e.g. Post-Purchase Satisfaction Survey" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Survey Type <span class="text-danger">*</span></label>
                    <select name="type" class="form-select" required>
                        <option value="csat" selected>CSAT (Customer Satisfaction 1-5 Stars)</option>
                        <option value="nps">NPS (Net Promoter Score 0-10)</option>
                        <option value="custom">Custom Feedback Questions</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Primary Survey Question</label>
                    <input type="text" name="question" class="form-control" value="How likely are you to recommend Dhanode AI to a friend or colleague?">
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                <a href="/admin/feedback-re-engagement/feedback-forms" class="btn btn-light">Cancel</a>
                <button type="submit" class="btn btn-navy"><i class="bi bi-check-lg me-1"></i> Save Survey Form</button>
            </div>
        </form>
    </div>
</div>
@endsection
