@extends('layouts.admin')

@section('content')
<x-page-header 
    title="AI Training Q&A Categories" 
    subtitle="Group business knowledge base questions into logical categories (Pricing, Features, Policies, Support)"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'AI Training' => '/admin/ai-training/ai-readiness-dashboard', 'Categories' => '#']"
>
    <x-slot:actions>
        <button class="btn btn-navy btn-sm" data-bs-toggle="modal" data-bs-target="#newCategoryModal"><i class="bi bi-plus-lg me-1"></i> Add Category</button>
    </x-slot:actions>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-folder me-2"></i>Configured Knowledge Categories</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Category Name</th>
                        <th>Description</th>
                        <th>Question Count</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-semibold text-navy"><i class="bi bi-tag text-primary me-2"></i> Pricing & Plans</td>
                        <td>Subscription tiers, billing cycles, discounts, and payment methods</td>
                        <td><span class="badge bg-primary">18 Questions</span></td>
                        <td><span class="badge bg-success-subtle text-success border border-success-subtle">Active</span></td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-light border"><i class="bi bi-pencil"></i></button>
                            <button class="btn btn-sm btn-light border text-danger"><i class="bi bi-trash"></i></button>
                        </td>
                    </tr>
                    <tr>
                        <td class="fw-semibold text-navy"><i class="bi bi-tag text-success me-2"></i> WhatsApp Automation FAQs</td>
                        <td>Setup, template approvals, API limits, and broadcast guidelines</td>
                        <td><span class="badge bg-success">24 Questions</span></td>
                        <td><span class="badge bg-success-subtle text-success border border-success-subtle">Active</span></td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-light border"><i class="bi bi-pencil"></i></button>
                            <button class="btn btn-sm btn-light border text-danger"><i class="bi bi-trash"></i></button>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
