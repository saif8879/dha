@extends('layouts.admin')

@section('content')
<x-page-header 
    title="AI Completion Logs & Token Usage" 
    subtitle="Audit trail of AI completions, input/output token counts, and cost breakdown per query"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'AI Training' => '/admin/ai-training/ai-readiness-dashboard', 'Generation Logs' => '#']"
>
</x-page-header>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <x-kpi-card title="Total Queries Processed" value="4,820 Queries" trend="100% Success" icon="bi-chat-left-text" color="primary" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="Total Tokens Consumed" value="1.2M Tokens" trend="Avg 248 tokens/req" icon="bi-cpu" color="success" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="Estimated API Cost" value="₹420.50" trend="Within Budget" icon="bi-currency-rupee" color="info" />
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-clock-history me-2"></i>Completion Generation Feed</h6>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0 small">
                <thead class="table-light">
                    <tr>
                        <th>Timestamp</th>
                        <th>Model</th>
                        <th>Input Tokens</th>
                        <th>Output Tokens</th>
                        <th>Latency</th>
                        <th>Cost</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td>10:35 AM</td>
                        <td><span class="badge bg-light text-dark">gpt-4o</span></td>
                        <td>180</td>
                        <td>64</td>
                        <td>620 ms</td>
                        <td>₹0.12</td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
