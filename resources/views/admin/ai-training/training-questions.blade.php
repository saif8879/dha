@extends('layouts.admin')

@section('content')
<x-page-header 
    title="AI Training Q&A Dataset" 
    subtitle="Business-specific question and answer pairs used to train AI chatbot response accuracy"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'AI Training' => '/admin/ai-training/ai-readiness-dashboard', 'Questions' => '#']"
>
    <x-slot:actions>
        <a href="/admin/ai-training/training-session" class="btn btn-navy btn-sm"><i class="bi bi-play-circle me-1"></i> Start Interactive Training Wizard</a>
    </x-slot:actions>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-question-circle me-2"></i>Q&A Training Dataset Pairs</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Question / Prompt</th>
                        <th>Category</th>
                        <th>Confidence Score</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <div class="fw-semibold text-navy">What is the cost of the Business Automation plan?</div>
                            <small class="text-muted">Keywords: cost, price, automation, plan</small>
                        </td>
                        <td><span class="badge bg-light text-dark">Pricing & Plans</span></td>
                        <td><span class="badge bg-success">98% Accuracy</span></td>
                        <td><span class="badge bg-success-subtle text-success border border-success-subtle">Trained</span></td>
                        <td class="text-end">
                            <a href="/admin/ai-training/training-answers" class="btn btn-sm btn-light border"><i class="bi bi-pencil me-1"></i> Edit Answer</a>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
