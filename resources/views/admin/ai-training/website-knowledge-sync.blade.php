@extends('layouts.admin')

@section('content')
<x-page-header
    title="Import a Website Page"
    subtitle="Read the text of a public page, review it, then approve it for your AI"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'AI Training' => '/admin/ai-training/training-session', 'Website import' => '#']"
>
    <x-slot:actions><a href="{{ route('admin.ai-training.knowledge-sources') }}" class="btn btn-outline-secondary btn-sm"><i class="bi bi-arrow-left me-1"></i> Knowledge sources</a></x-slot:actions>
</x-page-header>
@if(session('success'))<div class="alert alert-success">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger">{{ $errors->first() }}</div>@endif

<form action="{{ route('admin.ai-training.website.store') }}" method="POST" class="card border-0 shadow-sm rounded-3 p-4 mb-4">
    @csrf
    <div class="row g-3">
        <div class="col-md-7"><label class="form-label fw-semibold" for="url">Page address</label><input id="url" type="url" name="url" maxlength="1000" class="form-control" value="{{ old('url') }}" placeholder="https://yourbusiness.com/services" required><div class="form-text">One page at a time. Add each important page separately.</div></div>
        <div class="col-md-5"><label class="form-label fw-semibold" for="branch_id">Use it for</label><select id="branch_id" name="branch_id" class="form-select"><option value="business">Whole business</option>@foreach($branches as $b)<option value="{{ $b->public_id }}" @selected($branch?->public_id === $b->public_id)>{{ $b->name }}</option>@endforeach</select></div>
    </div>
    <div class="text-end mt-3"><button type="submit" class="btn btn-navy"><i class="bi bi-globe me-1"></i> Read page</button></div>
</form>

@forelse($sources as $source)
    <div class="card border-0 shadow-sm rounded-3 p-4 mb-3">
        <div class="d-flex flex-wrap justify-content-between gap-2">
            <div><b>{{ $source->title }}</b><div class="small text-muted text-break">{{ $source->source_url }}</div></div>
            <span class="badge align-self-start {{ ['approved' => 'bg-success', 'failed' => 'bg-danger', 'pending_approval' => 'bg-warning text-dark'][$source->status] ?? 'bg-secondary' }}">{{ ['approved' => 'Approved', 'failed' => 'Failed', 'pending_approval' => 'Waiting for approval'][$source->status] ?? 'Reading page' }}</span>
        </div>
        @if($source->error_message)<p class="text-danger small mt-2 mb-0">{{ $source->error_message }}</p>@endif
        @if($text = $source->documents->last()?->normalized_content)<details class="mt-3"><summary>Review the text</summary><div class="border rounded-3 p-3 mt-2 small" style="white-space:pre-wrap;max-height:320px;overflow:auto">{{ $text }}</div></details>@endif
        <div class="d-flex gap-2 mt-3">
            @if($source->status === 'pending_approval')
                @if($canReview)<form method="POST" action="{{ route('admin.ai-training.sources.approve', $source->public_id) }}">@csrf<button class="btn btn-success btn-sm"><i class="bi bi-check-lg"></i> Approve</button></form>
                @else<span class="small text-muted align-self-center">The owner, an admin or a reviewer must approve this.</span>@endif
            @endif
            <form method="POST" action="{{ route('admin.ai-training.sources.delete', $source->public_id) }}" onsubmit="return confirm('Remove this page from your AI knowledge?')">@csrf @method('DELETE')<button class="btn btn-outline-danger btn-sm"><i class="bi bi-trash"></i> Remove</button></form>
        </div>
    </div>
@empty
    <div class="card border-0 shadow-sm rounded-3 p-5 text-center text-muted">No website pages imported yet.</div>
@endforelse
{{ $sources->links() }}
@endsection
