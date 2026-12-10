@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Create Re-engagement Campaign" 
    subtitle="Design winback message template, offer details, and target inactive customer group"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Feedback' => '/admin/feedback-re-engagement/re-engagement-campaigns', 'Create Campaign' => '#']"
>
    <x-slot:actions>
        <a href="/admin/feedback-re-engagement/re-engagement-campaigns" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Back to Campaigns</a>
    </x-slot:actions>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-4">
        <form action="#" method="POST">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Campaign Name <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control" placeholder="e.g. Inactive Client 15% Winback Offer" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label fw-semibold">Target Cohort Segment</label>
                    <select name="segment" class="form-select">
                        <option value="lapsed_vip" selected>Lapsed VIP Accounts (>60 Days Inactive)</option>
                        <option value="inactive_90">Inactive > 90 Days</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label fw-semibold">Winback Message Copy</label>
                    <textarea name="message" class="form-control" rows="3" placeholder="We miss you! Use code WINBACK15 to get 15% off your next service."></textarea>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                <a href="/admin/feedback-re-engagement/re-engagement-campaigns" class="btn btn-light">Cancel</a>
                <button type="submit" class="btn btn-navy"><i class="bi bi-send me-1"></i> Launch Winback Campaign</button>
            </div>
        </form>
    </div>
</div>
@endsection
