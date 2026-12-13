{{-- Add → Train → Test → Approve → Activate. Needs $stage (from TrainingService::stage). --}}
@php
    $trainingSteps = ['train' => 'Add & train', 'test' => 'Test', 'approve' => 'Approve', 'activate' => 'Activate', 'active' => 'Active'];
    $currentStep = array_search($stage, array_keys($trainingSteps), true);
@endphp
<ol class="list-unstyled d-flex flex-wrap gap-2 mb-3" id="trainingSteps" aria-label="Training progress">
    @foreach(array_values($trainingSteps) as $index => $label)
        <li class="badge rounded-pill px-3 py-2 {{ $index < $currentStep || $stage === 'active' ? 'bg-success' : ($index === $currentStep ? 'bg-primary' : 'bg-light text-secondary border') }}" @if($index === $currentStep) aria-current="step" @endif>
            @if($index < $currentStep || $stage === 'active')<i class="bi bi-check-lg"></i>@endif {{ $index + 1 }}. {{ $label }}
        </li>
    @endforeach
</ol>
