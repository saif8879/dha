@extends('layouts.admin')

@section('content')
<x-page-header
    title="Search Approved Knowledge"
    subtitle="See what the AI finds in your approved knowledge for a customer question"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'AI Training' => '/admin/ai-training/training-session', 'Knowledge search' => '#']"
/>

<form method="GET" class="card border-0 shadow-sm rounded-3 p-4 mb-4">
    <label class="form-label fw-semibold" for="q">Customer question</label>
    <div class="input-group">
        <input id="q" type="text" name="q" maxlength="500" class="form-control" value="{{ $query }}" placeholder="For example: What is your refund policy?" required>
        <button class="btn btn-navy" type="submit"><i class="bi bi-search me-1"></i> Search</button>
    </div>
</form>

@if($query !== '')
    <div class="card border-0 shadow-sm rounded-3 p-4">
        @forelse($results as $chunk)
            <div class="border-bottom py-3">
                <div class="d-flex justify-content-between gap-3 mb-2">
                    <b>{{ $chunk->source_label }}</b>
                    <span class="badge bg-success-subtle text-success border border-success-subtle align-self-start">{{ round($chunk->relevance_score * 100) }}% word match</span>
                </div>
                <p class="mb-0 small" style="white-space:pre-wrap">{{ \Illuminate\Support\Str::limit($chunk->content, 600) }}</p>
            </div>
        @empty
            <p class="text-muted mb-0">No approved knowledge matches this question. Add it in AI Training or upload a document.</p>
        @endforelse
    </div>
@endif
@endsection
