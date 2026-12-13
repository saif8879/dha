@extends('layouts.admin')

@section('content')
<x-page-header
    title="Training Questions"
    subtitle="The questions asked in AI training and the answers your team gave"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'AI Training' => '/admin/ai-training/training-session', 'Questions' => '#']"
>
    <x-slot:actions>
        <a href="{{ route('admin.ai-training.training-session') }}" class="btn btn-navy btn-sm"><i class="bi bi-play-circle me-1"></i> Continue training</a>
    </x-slot:actions>
</x-page-header>

@php($topics = \App\Services\AI\AdaptiveTrainingQuestionService::topicList())
<div class="card border-0 shadow-sm rounded-3">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light"><tr><th>Question</th><th>Answer</th><th>Topic</th><th>Status</th><th class="text-end">Action</th></tr></thead>
            <tbody>
                @forelse($questions as $row)
                    <tr>
                        <td class="fw-semibold text-navy" style="min-width:220px">{{ $row->question?->question }}</td>
                        <td style="min-width:240px;white-space:pre-wrap">{{ \Illuminate\Support\Str::limit($row->answer_text, 240) }}</td>
                        <td>{{ $topics[\App\Services\AI\AdaptiveTrainingQuestionService::topicOf($row->question)]['name'] ?? 'General' }}</td>
                        <td>
                            @if($row->approval_status === 'approved' && $session->status === 'published')<span class="badge bg-success">Active</span>
                            @elseif($row->approval_status === 'approved')<span class="badge bg-primary">Approved</span>
                            @else<span class="badge bg-warning text-dark">Waiting for approval</span>@endif
                        </td>
                        <td class="text-end"><a href="{{ route('admin.ai-training.training-answers') }}#answer-{{ $row->id }}" class="btn btn-sm btn-light border text-nowrap"><i class="bi bi-pencil me-1"></i> Edit answer</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-center text-muted p-5">No training answers yet. Start the training to add them.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
