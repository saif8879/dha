@extends('layouts.admin')

@section('content')
<x-page-header 
    title="AI Prompt Studio" 
    subtitle="Design custom AI system prompts, test temperature and token limits, and preview outputs"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'AI Studio' => '#']"
/>

<div class="row g-4">
    <div class="col-lg-6">
        <div class="card card-custom p-4">
            <h5 class="fw-bold text-navy mb-3"><i class="bi bi-code-slash text-teal me-2"></i> System Prompt Configuration</h5>
            <form>
                <div class="mb-3">
                    <label class="form-label fw-semibold small text-secondary">Select AI Persona</label>
                    <select class="form-select">
                        <option>WhatsApp Sales Assistant</option>
                        <option>Customer Support Agent</option>
                        <option>Lead Qualifier</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold small text-secondary">System Instruction Prompt</label>
                    <textarea class="form-control font-monospace text-sm" rows="8">You are an expert AI sales consultant for Dhanode AI. Provide helpful, concise answers based only on the retrieved company knowledge base.</textarea>
                </div>
                <button type="button" class="btn btn-navy"><i class="bi bi-play-fill me-1"></i> Run Test Prompt</button>
            </form>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card card-custom p-4 h-100 bg-light">
            <h5 class="fw-bold text-navy mb-3"><i class="bi bi-terminal text-emerald me-2"></i> Real-time Output Preview</h5>
            <div class="p-3 bg-dark text-white rounded font-monospace small" style="min-height: 250px;">
                Hello! Welcome to Dhanode AI. How can I assist your business growth today?
            </div>
        </div>
    </div>
</div>
@endsection
