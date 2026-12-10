@extends('layouts.admin')

@section('content')
<x-page-header 
    title="Meta Ad Lead Webhook Ingestion Events" 
    subtitle="Real-time Webhook log of instant leads submitted from Facebook & Instagram Ad campaigns"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'Meta Ads' => '/admin/meta-ads/ads', 'Lead Events' => '#']"
>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-lightning-charge me-2"></i>Real-Time Lead Webhook Feed</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0 font-monospace small">
                <thead class="table-light">
                    <tr>
                        <th>Timestamp</th>
                        <th>Lead ID</th>
                        <th>Ad Campaign</th>
                        <th>Lead Details</th>
                        <th>Ingestion Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>10:42 AM</td>
                        <td><code>leadgen_987123</code></td>
                        <td>Festive Offer Lead Gen</td>
                        <td>Neha Kapoor (+91 98765 11223)</td>
                        <td><span class="badge bg-success">Ingested to CRM</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
