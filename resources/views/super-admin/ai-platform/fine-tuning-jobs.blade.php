@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Custom Model Fine-Tuning Jobs</h4>
        <p class="text-muted small mb-0">Domain-specific LLM fine-tuning runs (OpenAI gpt-4o-mini custom weights)</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0 font-monospace small">
                <thead class="table-light">
                    <tr>
                        <th>Job ID</th>
                        <th>Base Model</th>
                        <th>Dataset File</th>
                        <th>Validation Loss</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td><code>ftjob_98123</code></td>
                        <td>gpt-4o-mini-2024-07-18</td>
                        <td>indian_crm_slang_v2.jsonl</td>
                        <td>0.142</td>
                        <td><span class="badge bg-success">SUCCEEDED</span></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
