@extends('layouts.admin')

@section('content')
<x-page-header 
    title="AI Bot Sandbox & Playground" 
    subtitle="Simulate real customer chats, test RAG knowledge retrieval, and fine-tune temperature & system prompt"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'AI Training' => '/admin/ai-training/ai-readiness-dashboard', 'Playground' => '#']"
>
</x-page-header>

<div class="row g-4">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-controller me-2"></i>Interactive Bot Tester Sandbox</h6>
                <button class="btn btn-outline-secondary btn-sm"><i class="bi bi-trash"></i> Clear Chat</button>
            </div>
            
            <div class="card-body bg-light p-4" style="min-height: 380px;">
                <div class="d-flex flex-column gap-3">
                    <div class="align-self-end bg-navy text-white p-3 rounded-3 shadow-sm" style="max-width: 75%;">
                        <p class="mb-0 small">Hi AI! What features are included in the Business Automation tier?</p>
                    </div>
                    <div class="align-self-start bg-white p-3 rounded-3 shadow-sm" style="max-width: 75%;">
                        <p class="mb-1 small text-dark">Hello! The Business Automation tier includes unlimited lead management, official WhatsApp Cloud API integration, automated AI auto-responders, and RAG document search.</p>
                        <small class="text-success d-block" style="font-size: 10px;"><i class="bi bi-database-check me-1"></i> RAG Source: Company_Product_Catalog.pdf (Similarity: 0.96)</small>
                    </div>
                </div>
            </div>

            <div class="card-footer bg-white p-3 border-top">
                <form action="#" method="POST">
                    @csrf
                    <div class="input-group">
                        <input type="text" class="form-control" placeholder="Type test prompt for AI Bot..." required>
                        <button class="btn btn-navy" type="submit"><i class="bi bi-send-fill me-1"></i> Test Prompt</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-white py-3">
                <h6 class="mb-0 fw-bold text-navy"><i class="bi bi-sliders me-2"></i>Model Parameters</h6>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Active LLM Model</label>
                    <select class="form-select form-select-sm">
                        <option value="gpt-4o">OpenAI GPT-4o</option>
                        <option value="gemini-1.5-pro">Google Gemini 1.5 Pro</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Temperature (Creativity): <span class="fw-bold text-navy">0.3</span></label>
                    <input type="range" class="form-range" min="0" max="1" step="0.1" value="0.3">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Top P Sampling: <span class="fw-bold text-navy">0.9</span></label>
                    <input type="range" class="form-range" min="0" max="1" step="0.1" value="0.9">
                </div>
                <div>
                    <label class="form-label small fw-semibold">System Prompt Directive</label>
                    <textarea class="form-control form-control-sm" rows="4">You are Dhanode AI assistant. Answer customer queries concisely using verified knowledge base docs only.</textarea>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
