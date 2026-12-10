@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Meta Ad Accounts" 
    subtitle="Manage connected Meta Ad accounts, daily ad spend limits, and currency settings"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Meta Ads' => '/admin/meta-ads/social-accounts', 'Ad Accounts' => '#']"
>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-credit-card-2-front me-2"></i>Connected Meta Ad Accounts</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Ad Account Name</th>
                        <th>Account ID</th>
                        <th>Currency</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>
                            <div class="fw-semibold text-navy">Dhanode AI Primary Ad Account</div>
                        </td>
                        <td><code>act_1029384756</code></td>
                        <td>INR (₹)</td>
                        <td><span class="badge bg-success-subtle text-success border border-success-subtle">ACTIVE</span></td>
                        <td class="text-end">
                            <a href="/admin/meta-ads/ads-insights-dashboard" class="btn btn-sm btn-light border"><i class="bi bi-graph-up me-1"></i> Insights</a>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
