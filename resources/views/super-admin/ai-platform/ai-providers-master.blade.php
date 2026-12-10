@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Global AI Model Providers & API Keys Master</h4>
        <p class="text-muted small mb-0">Configure master API keys for OpenAI (GPT-4o), Anthropic (Claude 3.5), Google Gemini, and Flux AI</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Provider Name</th>
                        <th>Default Model</th>
                        <th>API Key Masked</th>
                        <th>Latency</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-semibold text-navy"><i class="bi bi-cpu text-primary me-2"></i> OpenAI</td>
                        <td>gpt-4o / gpt-4o-mini</td>
                        <td><code>sk-proj-987...</code></td>
                        <td>120 ms</td>
                        <td><span class="badge bg-success">OPERATIONAL</span></td>
                        <td class="text-end"><button class="btn btn-sm btn-light border"><i class="bi bi-pencil"></i></button></td>
                    </tr>
                    <tr>
                        <td class="fw-semibold text-navy"><i class="bi bi-robot text-success me-2"></i> Google Gemini</td>
                        <td>gemini-1.5-pro</td>
                        <td><code>AIzaSy...</code></td>
                        <td>95 ms</td>
                        <td><span class="badge bg-success">OPERATIONAL</span></td>
                        <td class="text-end"><button class="btn btn-sm btn-light border"><i class="bi bi-pencil"></i></button></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
