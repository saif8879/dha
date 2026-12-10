@extends('layouts.admin')

@section('content')
<x-page-header 
    title="AI Provider Settings & Model Config" 
    subtitle="Configure LLM provider API keys (OpenAI, Google Gemini, Anthropic Claude) and default model parameters"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'AI Training' => '/admin/ai-training/ai-readiness-dashboard', 'Providers' => '#']"
>
</x-page-header>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <x-kpi-card title="Active Primary LLM" value="OpenAI GPT-4o" trend="Connected" icon="bi-cpu" color="success" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="Fallback LLM Provider" value="Gemini 1.5 Pro" trend="Standby Ready" icon="bi-cloud-check" color="primary" />
    </div>
    <div class="col-md-4">
        <x-kpi-card title="Monthly Token Cap" value="2,500,000" trend="42% Consumed" icon="bi-pie-chart" color="info" />
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-header bg-white py-3">
        <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-key me-2"></i>LLM Provider API Key Management</h6>
    </div>
    <div class="card-body p-4">
        <form action="#" method="POST">
            @csrf
            <div class="row g-4">
                <div class="col-md-6">
                    <div class="p-3 border rounded-3 bg-light">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="fw-bold text-navy mb-0"><i class="bi bi-robot text-primary me-2"></i> OpenAI (GPT-4o / GPT-4 Turbo)</h6>
                            <span class="badge bg-success">Active Provider</span>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">OpenAI API Key</label>
                            <input type="password" class="form-control" value="sk-proj-********************">
                        </div>
                        <div>
                            <label class="form-label small fw-semibold">Default Model</label>
                            <select class="form-select form-select-sm">
                                <option value="gpt-4o" selected>gpt-4o (Recommended)</option>
                                <option value="gpt-4-turbo">gpt-4-turbo</option>
                                <option value="gpt-3.5-turbo">gpt-3.5-turbo</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="p-3 border rounded-3 bg-light">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h6 class="fw-bold text-navy mb-0"><i class="bi bi-google text-danger me-2"></i> Google Gemini API</h6>
                            <span class="badge bg-secondary">Standby</span>
                        </div>
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">Gemini API Key</label>
                            <input type="password" class="form-control" placeholder="AIzaSy...">
                        </div>
                        <div>
                            <label class="form-label small fw-semibold">Default Model</label>
                            <select class="form-select form-select-sm">
                                <option value="gemini-1.5-pro" selected>gemini-1.5-pro</option>
                                <option value="gemini-1.5-flash">gemini-1.5-flash</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                <button type="submit" class="btn btn-navy"><i class="bi bi-check-lg me-1"></i> Save Provider Credentials</button>
            </div>
        </form>
    </div>
</div>
@endsection
