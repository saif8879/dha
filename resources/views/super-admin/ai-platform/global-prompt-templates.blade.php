@extends('layouts.super-admin')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="fw-bold text-navy mb-1">Global System Prompt Templates Master</h4>
        <p class="text-muted small mb-0">System-wide master prompts for customer support AI bot, lead classification, and marketing asset generation</p>
    </div>
</div>

<div class="card border-0 shadow-sm rounded-3">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>System Prompt Name</th>
                        <th>Target AI Function</th>
                        <th>Version</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-semibold text-navy">WhatsApp Agent Customer Support System Prompt</td>
                        <td>RAG Bot Conversational AI</td>
                        <td><span class="badge bg-light text-dark font-monospace">v3.2</span></td>
                        <td><span class="badge bg-success">ACTIVE</span></td>
                        <td class="text-end"><button class="btn btn-sm btn-light border"><i class="bi bi-pencil"></i></button></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
