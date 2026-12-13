@extends('layouts.admin')

@section('content')
<x-page-header
    title="Training Topics"
    subtitle="What the AI needs to know about {{ $business->name }}"
    :breadcrumbs="['Dashboard' => '/admin/dashboard/owner-dashboard', 'AI Training' => '/admin/ai-training/training-session', 'Topics' => '#']"
>
    <x-slot:actions>
        <a href="{{ route('admin.ai-training.training-session') }}" class="btn btn-navy btn-sm"><i class="bi bi-play-circle me-1"></i> Continue training</a>
    </x-slot:actions>
</x-page-header>

<div class="card border-0 shadow-sm rounded-3">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="table-light"><tr><th>Topic</th><th>What it covers</th><th>Needed</th><th>Answers</th></tr></thead>
            <tbody>
                @foreach($categories as $category)
                    <tr>
                        <td class="fw-semibold text-navy">{{ $category->name }}</td>
                        <td>{{ $category->description }}</td>
                        <td>{{ $category->required ? 'Required' : 'Optional' }}</td>
                        <td>@if($category->answers)<span class="badge bg-success">{{ $category->answers }} {{ \Illuminate\Support\Str::plural('answer', $category->answers) }}</span>@else<span class="badge bg-light text-secondary border">Not answered</span>@endif</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
