@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Account Deletion & Data Purge Request" 
    subtitle="Request permanent deletion of business tenant account, user accounts, and stored lead database"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Security' => '#', 'Account Deletion' => '#']"
>
</x-page-header>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card border-danger shadow-sm rounded-3">
            <div class="card-body p-4">
                <div class="text-center py-3 mb-3">
                    <i class="bi bi-exclamation-triangle text-danger display-3 mb-2 d-block"></i>
                    <h4 class="fw-bold text-danger">Permanent Account Deletion</h4>
                    <p class="text-muted">This action is irreversible. All leads, conversations, WhatsApp API tokens, and user credentials will be permanently erased after a 30-day grace period.</p>
                </div>

                <form action="#" method="POST">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Reason for Account Deletion</label>
                        <select name="reason" class="form-select">
                            <option value="closing_business">Closing Business Operations</option>
                            <option value="switching_platform">Switching to Another Platform</option>
                            <option value="privacy">Privacy & Data Concerns</option>
                        </select>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-semibold">Type "DELETE MY ACCOUNT" to Confirm <span class="text-danger">*</span></label>
                        <input type="text" class="form-control border-danger" placeholder="DELETE MY ACCOUNT" required>
                    </div>

                    <div class="d-flex justify-content-between align-items-center pt-3 border-top">
                        <a href="/admin/dashboard/owner-dashboard" class="btn btn-light">Cancel</a>
                        <button type="submit" class="btn btn-danger"><i class="bi bi-trash me-1"></i> Submit Permanent Deletion Request</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
